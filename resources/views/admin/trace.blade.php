@extends('admin.layout')
@section('title', 'Trace')
@section('content')
<div><h1>Trace a product</h1><p class="soft">Follow any piece from the raw material to the customer.</p></div>
<form class="acts" method="get"><input name="q" value="{{ $q }}" placeholder="Order, batch or delivery number" aria-label="Number to trace" style="max-width:360px" autofocus><button class="btn">Trace</button></form>
@if ($q !== '' && ! $found)<section class="card"><p>Nothing found for “{{ $q }}”. Try an order number like AC-1001, a batch like B-0001, or a supplier's invoice number.</p></section>@endif
@if ($found)<h2>{{ $found }}</h2>@if ($trails->isEmpty() && $direct->isEmpty())<section class="card"><p class="soft">It has not been used in, or sold from, any batch yet.</p></section>@endif @endif
@foreach ($trails as $t)@php $b = $t['batch']; @endphp
<section class="card"><div class="bar"><h2>{{ $b->variant->label() }}</h2><a href="{{ route('admin.batches.show', $b) }}">Open batch {{ $b->code }}</a></div>
<div class="trail"><div><h3>1. Raw material</h3>@forelse ($t['materials'] as $m)<p><b>{{ qty($m['qty']) }} {{ $m['unit'] }} {{ $m['name'] }}</b><br><span class="soft">{{ $m['lot']->supplier?->name ?? 'Supplier not recorded' }}, {{ $m['lot']->received_on->format('j M Y') }}{{ $m['lot']->reference ? ', ' . $m['lot']->reference : '' }}@if ($m['lot']->delivery), <a href="{{ route('admin.deliveries.show', $m['lot']->delivery) }}">{{ $m['lot']->delivery->papers()->count() ? 'see the papers' : 'see the delivery' }}</a>@endif</span></p>@empty<p class="soft">No materials recorded.</p>@endforelse</div>
<div><h3>2. Production</h3>@foreach ($b->events->reverse() as $e)<p><b>{{ $e->title }}</b><br><span class="soft">{{ $e->created_at->format('j M, H:i') }}{{ $e->user ? ', ' . $e->user->name : '' }}</span></p>@endforeach</div>
<div><h3>3. Sold</h3>@forelse ($t['orders'] as $o)<p><b>{{ qty($o['qty']) }} pcs, {{ $o['order']->number }}</b><br><span class="soft">{{ $o['order']->channel === 'pos' ? 'POS' : 'Online' }}, {{ $o['order']->created_at->format('j M Y') }}</span></p>@empty<p class="soft">None sold yet.</p>@endforelse @if ($b->lot)<p class="soft">{{ qty($b->lot->remaining) }} still in stock</p>@endif</div></div></section>@endforeach
@foreach ($direct as $m)<section class="card"><p><b>{{ qty(-$m->qty) }} × {{ $m->item->label() }}</b> was counted into stock by hand, so there is no batch behind it.</p></section>@endforeach
@endsection
