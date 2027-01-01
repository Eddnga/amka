@extends('admin.layout')
@section('title', 'Deliveries')
@section('content')
<div class="bar"><div><h1>Deliveries</h1><p class="soft">What came in, from who, and the papers to prove it.</p></div><a class="btn" data-pop href="{{ route('admin.deliveries.create') }}">Receive a delivery</a></div>
<nav class="tabs" aria-label="Deliveries"><a href="{{ route('admin.deliveries') }}" @if (! request('missing')) aria-current="page" @endif>All</a><a href="{{ route('admin.deliveries', ['missing' => 1]) }}" @if (request('missing')) aria-current="page" @endif>No papers ({{ $missing }})</a></nav>
<form class="find" role="search"><input type="search" name="q" value="{{ $q }}" placeholder="Supplier, invoice or delivery number" aria-label="Find a delivery"><button class="btn alt">Search</button>@if ($q !== '')<a href="{{ route('admin.deliveries') }}">Show all</a>@endif</form>
<section class="card flush"><div class="scroll"><table class="phone"><tbody>
@forelse ($deliveries as $d)<tr><td><a href="{{ route('admin.deliveries.show', $d) }}"><b>{{ $d->number }}</b></a>, {{ $d->supplier?->name ?? 'supplier not recorded' }}<br><span class="soft">{{ $d->things()->take(3)->map(fn ($t) => $t['amount'] . ' ' . $t['name'])->implode(', ') }}{{ $d->things()->count() > 3 ? ' and more' : '' }}</span></td><td class="r">{{ $d->received_on->format('j M Y') }}<br><b>{{ money($d->things()->sum('cost')) }}</b></td><td class="r">@if ($d->papers->isEmpty())<span class="tag warn">No papers</span>@else<span class="soft">{{ $d->papers->map->label()->implode(', ') }}</span>@endif</td></tr>
@empty<tr><td class="soft">{{ $q !== '' || request('missing') ? 'Nothing here.' : 'No deliveries yet. Press Receive a delivery when goods come in.' }}</td></tr>@endforelse
</tbody></table></div></section>@include('admin.pager', ['p' => $deliveries])
@endsection
