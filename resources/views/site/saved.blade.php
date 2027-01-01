@extends('site.layout')
@section('title', 'Saved | ' . $c->shop_name)
@push('head')<meta name="robots" content="noindex">@endpush
@if (! $asked)@section('body', 'data-needs-saved=1')@endif
@section('content')
<section class="wrap sec last"><div class="head"><h1>Saved for later</h1></div>
@if ($products->isEmpty())<div class="empty" style="padding-top:8px"><p>Tap the heart on anything you like and it waits for you here, on this phone or computer.</p><a class="btn" href="{{ route('shop') }}">Find something</a></div>
@else<div class="grid">@foreach ($products as $p)@include('site.card')@endforeach</div>@endif</section>
@endsection
