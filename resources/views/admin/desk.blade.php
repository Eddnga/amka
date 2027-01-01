@extends('admin.layout')
@section('title', 'Store desk')
@section('content')
@php $ico = fn ($n) => \App\Support\Icons::admin($n, 22); @endphp
<div class="desk" id="desk" data-url="{{ route('admin.inventory.log') }}" data-start="{{ $start }}">
<div class="bar"><div><h1>Store desk</h1><p class="soft">Log what people take or bring back. They sign on the screen.</p></div><a href="{{ route('admin.inventory') }}">Inventory</a></div>
@if ($done)<section class="card done" role="status"><h2>Saved, slip {{ $done->number }}</h2><p>{{ $done->name }} {{ $done->isOut() ? 'took' : 'brought back' }} {{ $done->movements->map(fn ($m) => $m->item->amount(abs($m->quantity)) . ' ' . $m->item->name)->implode(', ') }}.</p><div class="acts"><a class="btn alt" href="{{ route('admin.inventory.slip', $done) }}" target="_blank">Print the slip</a></div></section>@endif
<div class="switch" role="group" aria-label="What is happening"><button type="button" data-mode="out" aria-pressed="true">Taking out</button><button type="button" data-mode="back" aria-pressed="false">Bringing back</button></div>
<section class="card"><h2 id="whoh">Who is taking it?</h2>
    <div id="picked" class="bar" hidden><b></b><button type="button" class="btn alt" id="change">Change</button></div>
    <div id="picker"><input type="search" id="find" placeholder="Type a name" aria-labelledby="whoh" autocomplete="off"><div class="picks" id="people"></div></div>
    <label class="f" id="phonebox" hidden>Phone<small>Optional</small><input type="tel" id="phone" maxlength="40"></label></section>
<section class="card" id="what" hidden><h2 id="whath">What are they taking?</h2>
    <div id="scanbox"><input type="search" id="scan" placeholder="Scan a code or type the item" aria-labelledby="whath" autocomplete="off"><div class="picks" id="found"></div></div>
    <div id="lines"></div></section>
<section class="card" id="sign" hidden><h2>Sign and save</h2><label class="f">Note<small>Optional</small><input id="note" maxlength="300"></label>
    <div><div class="bar"><b id="signer"></b><button type="button" class="link" id="wipe">Clear</button></div><canvas id="pad" role="img" aria-label="Signature box. Signing is optional."></canvas></div>
    <p class="red" id="oops" role="alert" hidden></p><button type="button" class="btn" id="save">Save</button></section>
</div>
<script type="application/json" id="deskdata">{!! json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endsection
@push('scripts')<script src="{{ asset('js/send.js') }}?v={{ @filemtime(public_path('js/send.js')) }}"></script><script src="{{ asset('js/desk.js') }}?v={{ @filemtime(public_path('js/desk.js')) }}"></script>@endpush
