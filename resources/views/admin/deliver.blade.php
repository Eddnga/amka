@extends('admin.layout')
@section('title', 'Receive a delivery')
@section('content')
<form class="desk" id="deliver" action="{{ route('admin.deliveries.store') }}" data-start="{{ $start }}" data-file="{{ $limits['file'] }}" data-all="{{ $limits['all'] }}" novalidate>
<div class="bar"><div><h1>Receive a delivery</h1><p class="soft">Everything that came together, with its papers.</p></div><a href="{{ route('admin.deliveries') }}">Deliveries</a></div>
<section class="card"><h2>Who brought it?</h2><div class="g2"><label class="f">Supplier<input name="supplier" list="sups" maxlength="160" autocomplete="off" placeholder="Choose or type a new one"></label><label class="f">Date<input type="date" name="received_on" value="{{ today()->toDateString() }}" required></label></div><datalist id="sups">@foreach ($suppliers as $s)<option value="{{ $s }}">@endforeach</datalist></section>
<section class="card"><h2 id="whath">What came in?</h2><div><input type="search" id="scan" placeholder="Scan a code or type a name" aria-labelledby="whath" autocomplete="off"><div class="picks" id="found"></div></div><div id="lines"></div><p class="soft">Not in the list? Add it first under Inventory or Materials.</p></section>
<section class="card"><h2>Papers</h2><p class="soft">Take a photo or choose a PDF. You can also add them later.</p><div id="papers"></div><div><button type="button" class="btn alt" id="more">Add another paper</button></div></section>
<section class="card"><label class="f">Note<small>Damaged, short or anything to remember</small><input name="note" maxlength="300"></label><p class="red" id="oops" role="alert" hidden></p><button class="btn" id="save">Save the delivery</button></section>
</form>
<template id="papert"><div class="paper">@include('admin.paper-fields')<button type="button" class="link">Remove</button></div></template>
<script type="application/json" id="things">{!! json_encode($things, JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endsection
@push('scripts')@foreach (['send', 'deliver'] as $f)<script src="{{ asset("js/$f.js") }}?v={{ @filemtime(public_path("js/$f.js")) }}"></script>@endforeach @endpush
