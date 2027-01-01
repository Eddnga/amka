@extends('admin.layout')
@section('title', 'Visitor insights')
@section('content')
@php
    $ico = fn ($n) => \App\Support\Icons::admin($n, 22);
    $max = max(1, $series->max(1));
    $rate = fn ($o, $v) => $v ? min(100, round($o / $v * 100, 1)) : 0;
    $than = ['1' => 'yesterday', '7' => 'the 7 days before', '30' => 'the 30 days before', '90' => 'the 90 days before'][$days];
    $diff = fn ($a, $b) => $b ? (($p = (int) round(($a - $b) / $b * 100)) === 0 ? 'same as ' . $than : ($p > 0 ? 'up ' : 'down ') . abs($p) . '% on ' . $than) : '';
@endphp
<div class="bar"><div><h1>Visitor insights</h1><p class="soft">{{ $live === 1 ? '1 person is' : $live . ' people are' }} on the shop now.</p></div>
<nav class="tabs" aria-label="Period">@foreach (\App\Http\Controllers\Admin\InsightController::PERIODS as $d => $l)<a href="{{ route('admin.insights', ['d' => $d]) }}" @if ($d === $days) aria-current="page" @endif>{{ $l }}</a>@endforeach</nav></div>
<div class="kpis">
    <div><i>{!! $ico('users') !!}</i><b>{{ number_format($now->people) }}</b><span>visitors</span><span>{{ $diff($now->people, $was->people) }}</span></div>
    <div><i>{!! $ico('eye') !!}</i><b>{{ number_format($now->views) }}</b><span>pages opened</span><span>{{ $diff($now->views, $was->views) }}</span></div>
    <div><i>{!! $ico('inbox') !!}</i><b>{{ number_format($orders) }}</b><span>online {{ $orders === 1 ? 'order' : 'orders' }}</span><span>{{ $diff($orders, $ordersWas) }}</span></div>
    <div><i>{!! $ico('trend') !!}</i><b>{{ $rate($orders, $now->people) }}</b><span>orders for every 100 visitors</span></div>
</div>
@if (! $now->views)<section class="card"><h2>No visits in this time yet</h2><p class="soft">Visits are counted from the day this was added. Your own visits are not counted while you are signed in, so open the shop in a private window to test it.</p></section>@else
<section class="card"><div class="bar"><h2>{{ $days === 1 ? 'Today, hour by hour' : 'Day by day' }}</h2><p class="key"><span class="a"></span>Pages opened <span class="b"></span>Visitors</p></div>
<div class="visits" role="img" aria-label="{{ $series->map(fn ($s) => "$s[0]: $s[2] visitors, $s[1] pages")->implode('; ') }}">@foreach ($series as [$l, $v, $u])<div title="{{ $l }}: {{ $u }} visitors, {{ $v }} pages"><i style="height:{{ round($v / $max * 100) }}%"></i><i style="height:{{ round($u / $max * 100) }}%"></i></div>@endforeach</div>
<div class="bar soft"><span>{{ $series->first()[0] }}</span><span>{{ $series[intdiv($series->count(), 2)][0] }}</span><span>{{ $series->last()[0] }}</span></div></section>
<div class="cols"><section class="card"><h2>From visit to order</h2>@include('admin.rank', ['rows' => $steps])</section>
<section class="card flush"><div class="bar"><h2>Products people look at</h2></div><div class="scroll"><table><thead><tr><th>Product</th><th class="r">Looked</th><th class="r">Ordered</th></tr></thead><tbody>@forelse ($products as $p)<tr><td>@if ($p['product']->trashed()){{ $p['product']->name }}@else<a href="{{ route('admin.products.edit', $p['product']) }}">{{ $p['product']->name }}</a>@endif</td><td class="r">{{ $p['looked'] }}</td><td class="r">{{ $p['ordered'] }}</td></tr>@empty<tr><td colspan="3" class="soft">Nobody opened a product yet.</td></tr>@endforelse</tbody></table></div></section></div>
<div class="cols"><section class="card"><h2>How they found you</h2>@include('admin.rank', ['rows' => collect(['Typed the address, or from WhatsApp' => $direct])->merge($refs)->sortDesc()])</section>
<section class="card"><h2>Other pages</h2>@include('admin.rank', ['rows' => $pages->mapWithKeys(fn ($p) => [\Illuminate\Support\Str::before($p->title ?: $p->path, ' | ') . ' (' . $p->path . ')' => $p->people])])</section></div>
<div class="cols"><section class="card"><div class="bar"><h2>Countries</h2>@if ($unplaced)<form method="post" action="{{ route('admin.insights.locate') }}">@csrf<button class="btn alt">Find {{ $unplaced }} more</button></form>@endif</div>@include('admin.rank', ['rows' => $countries->mapWithKeys(fn ($x) => [\App\Support\Insights::flag($x->cc) . $x->country => $x->n]), 'none' => 'Press Find to look up where visitors are.'])</section>
<section class="card"><h2>Towns</h2>@include('admin.rank', ['rows' => $cities->mapWithKeys(fn ($x) => [\App\Support\Insights::flag($x->cc) . $x->city . ', ' . $x->country => $x->n]), 'none' => 'Towns appear after the countries are looked up.'])</section></div>
<div class="cols"><section class="card"><h2>Phone or computer</h2>@include('admin.rank', ['rows' => $devices])</section><section class="card"><h2>Browsers</h2>@include('admin.rank', ['rows' => $browsers])</section>
@if ($missing->isNotEmpty())<section class="card"><h2>Links that go nowhere</h2>@include('admin.rank', ['rows' => $missing])</section>@endif</div>
<section class="card flush"><div class="bar"><h2>Latest visitors</h2></div><div class="scroll"><table class="phone"><tbody>@foreach ($latest as $v)<tr><td><b>{{ $v->country ? \App\Support\Insights::flag($v->cc) . ($v->city ? $v->city . ', ' : '') . $v->country : 'Place not known yet' }}</b><br><span class="soft">{{ $v->device }}, {{ $v->browser }}{{ $v->referrer ? ', from ' . $v->referrer : '' }}</span></td><td class="r">{{ \Illuminate\Support\Carbon::parse($v->seen)->diffForHumans() }}<br><span class="soft">{{ $v->n }} {{ $v->n == 1 ? 'page' : 'pages' }}</span></td><td class="soft">Started at {{ \Illuminate\Support\Str::before($v->first, ' | ') ?: 'an unknown page' }}</td></tr>@endforeach</tbody></table></div></section>
@endif
<p class="soft">Counted on your own server, with no cookies. Staff who are signed in and search robots are left out. Finding a place sends the visitor's internet address to ipwho.is once, then it is deleted here; any left are deleted after 2 days. Visits older than {{ \App\Support\Insights::KEEP_DAYS }} days are removed.</p>
@endsection
