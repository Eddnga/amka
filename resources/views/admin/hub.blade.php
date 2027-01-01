@extends('admin.layout')
@section('title', 'Designer hub')
@section('content')
@php
    $ico = fn ($n) => \App\Support\Icons::admin($n, 22); $boss = auth()->user()->can_do(); $url = fn ($x) => route('admin.hub', $x);
    $money = auth()->user()->can_do('cashier'); $dayPlans = $plans->where('active', true)->where('period', 'day');
    $cover = fn ($d) => ($s = $d->stayOn(today())) ? $s->name . ' until ' . $s->ends_on->format('j M Y') : (($l = $d->lastStay()) ? ($l->ends_on->lt(today()) ? 'Booking ended ' : 'Starts ') . ($l->ends_on->lt(today()) ? $l->ends_on : $l->starts_on)->format('j M') : 'Pays by the day');
@endphp
<div class="bar"><div><h1>Designer hub</h1><p class="soft">Fashion designers who work here, what they use and what they owe.</p></div><div class="acts"><button class="btn alt" data-open="newdesigner">{!! $ico('plus') !!}New designer</button></div></div>
<div class="kpis">
    <a href="{{ $url([]) }}"><i>{!! $ico('home') !!}</i><b>{{ $sum['here'] }}</b><span>here now</span></a>
    <a href="{{ $url(['tab' => 'designers']) }}"><i>{!! $ico('calendar') !!}</i><b>{{ $sum['booked'] }}</b><span>on a month or year</span></a>
    <a href="{{ $url(['tab' => 'designers']) }}"><i>{!! $ico('file') !!}</i><b>{{ money($sum['owed']) }}</b><span>designers still owe</span></a>
    <div><i>{!! $ico('trend') !!}</i><b>{{ money($sum['got']) }}</b><span>received in {{ now()->format('F') }}</span></div>
</div>
@if ($plans->where('active', true)->isEmpty())<section class="card"><h2>Set the prices first</h2><p>{{ $boss ? 'Add what you charge for a day, a month and a year. Then designers can be checked in.' : 'An admin has to add the daily, monthly and yearly prices before designers can be checked in.' }}</p>@if ($boss)<div><button class="btn" data-open="plan" data-action="{{ route('admin.hub.plan') }}" data-fill="{{ json_encode(['name' => '', 'period' => 'day', 'price' => '']) }}">Add a price</button></div>@endif</section>@endif
<nav class="tabs" aria-label="Designer hub">@foreach ($tabs as $k => $l)<a href="{{ $url($k === 'today' ? [] : ['tab' => $k]) }}" @if ($tab === $k) aria-current="page" @endif>{{ $l }}</a>@endforeach</nav>

@if ($tab === 'today')
<div class="cols"><section class="card flush"><div class="bar"><h2>{{ now()->format('l j F') }}</h2></div><div class="scroll"><table class="phone"><tbody>
@forelse ($visits as $v)<tr><td><a href="{{ route('admin.hub.designer', $v->designer) }}"><b>{{ $v->designer->name }}</b></a><br><span class="soft">{{ $v->designer->craft }}</span></td><td class="r">In {{ $v->in_at->format('H:i') }}@if ($v->out_at)<br><span class="soft">Out {{ $v->out_at->format('H:i') }}</span>@endif</td><td class="r">@if (! $v->out_at)<form method="post" action="{{ route('admin.hub.out', $v) }}">@csrf<button class="btn alt">Check out</button></form>@endif</td></tr>
@empty<tr><td class="soft">Nobody has come in yet today.</td></tr>@endforelse</tbody></table></div></section>
<section class="card flush"><div class="bar"><h2>Check someone in</h2></div><div class="scroll"><table class="phone"><tbody>
@forelse ($people->reject(fn ($d) => isset($here[$d->id])) as $d)<tr><td><a href="{{ route('admin.hub.designer', $d) }}"><b>{{ $d->name }}</b></a><br><span class="soft">{{ $cover($d) }}</span></td><td class="r">@if ($d->owes() > 0)<span class="tag bad">Owes {{ money($d->owes()) }}</span>@endif</td><td class="r">@include('admin.hub-in')</td></tr>
@empty<tr><td class="soft">{{ $people->isEmpty() ? 'Add the first designer to begin.' : 'Everyone is already in.' }}</td></tr>@endforelse</tbody></table></div></section></div>
@endif

@if ($tab === 'designers')
<form class="find" role="search"><input type="hidden" name="tab" value="designers"><input type="search" name="q" value="{{ $q }}" placeholder="Name, phone or what they make" aria-label="Find a designer"><button class="btn alt">Search</button>@if ($q !== '')<a href="{{ $url(['tab' => 'designers']) }}">Show all</a>@endif</form>
<section class="card flush"><div class="scroll"><table class="phone"><tbody>
@forelse ($designers as $d)<tr @unless ($d->active) style="opacity:.6" @endunless><td><a href="{{ route('admin.hub.designer', $d) }}"><b>{{ $d->name }}</b></a><br><span class="soft">{{ collect([$d->craft, $d->phone, $d->active ? null : 'No longer comes'])->filter()->implode(', ') }}</span></td><td class="r">@if ($d->owes() > 0)<b class="red">Owes {{ money($d->owes()) }}</b>@elseif ($d->owes() < 0)<b>{{ money(-$d->owes()) }} paid ahead</b>@else<span class="soft">All paid</span>@endif</td><td class="r">{{ $cover($d) }}</td></tr>
@empty<tr><td class="soft">{{ $q !== '' ? 'Nobody matches.' : 'No designers yet.' }}</td></tr>@endforelse</tbody></table></div></section>
@endif

@if ($tab === 'prices')
<div class="bar"><p class="soft">A new price only counts for new days and bookings.</p><button class="btn" data-open="plan" data-action="{{ route('admin.hub.plan') }}" data-fill="{{ json_encode(['name' => '', 'period' => 'day', 'price' => '', 'active' => true]) }}">Add a price</button></div>
<section class="card flush"><div class="scroll"><table class="phone"><tbody>
@forelse ($plans as $p)<tr><td><b>{{ $p->name }}</b>@unless ($p->active) <span class="tag">Not used now</span>@endunless</td><td class="r">{{ money($p->price) }} a {{ $p->period }}</td><td class="r"><button class="btn alt" data-open="plan" data-action="{{ route('admin.hub.plan', $p) }}" data-fill="{{ json_encode(['name' => $p->name, 'period' => $p->period, 'price' => $p->price, 'active' => $p->active]) }}">Edit</button></td></tr>@empty<tr><td class="soft">No prices yet.</td></tr>@endforelse</tbody></table></div></section>
@endif

<x-modal id="newdesigner" title="New designer"><form method="post" action="{{ route('admin.hub.store') }}" data-send>@csrf @include('admin.designer-fields', ['d' => null])<p class="oops red" role="alert" hidden></p><button class="btn" data-save>Add designer</button></form></x-modal>
@if ($boss)<x-modal id="plan" title="Price"><form method="post" action="{{ route('admin.hub.plan') }}" data-send>@csrf @include('admin.plan-fields')<label class="check"><input type="checkbox" name="active" value="1" checked>We use this price now</label><p class="oops red" role="alert" hidden></p><button class="btn" data-save>Save price</button></form></x-modal>@endif
@include('admin.hub-checkin', ['list' => true])
@endsection
