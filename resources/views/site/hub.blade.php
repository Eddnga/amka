@extends('site.layout')
@section('title', 'A place to work for young designers | ' . $c->shop_name)
@section('description', \Illuminate\Support\Str::limit($c->hubpage_text, 155))
@section('image', $c->image('hubpage_image'))
@php
$chat = $c->whatsappUrl($c->hubpage_message) ?: ($c->contact_email ? 'mailto:' . $c->contact_email . '?subject=' . rawurlencode('Working at the hub') : null);
$ask = $c->whatsappUrl() ? 'Ask for a place on WhatsApp' : 'Ask for a place by email';
@endphp
@section('content')
<section class="hero"><div class="wrap">
    <div class="txt"><h1>{{ $c->hubpage_title }}</h1><p>{{ $c->hubpage_text }}</p>
        <div style="display:flex;flex-wrap:wrap;gap:10px">@if ($chat)<a class="btn sun" href="{{ $chat }}">{{ $ask }}</a>@endif <a class="btn white" href="#prices">See prices</a></div></div>
    <img class="one" src="{{ $c->image('hubpage_image') }}" alt="People working at a sewing machine">
</div></section>
<div class="band" aria-hidden="true"></div>
@if ($c->pairs('hubpage_points'))<section class="wrap sec"><div class="head"><h2>How it works</h2></div><div class="ways">@foreach ($c->pairs('hubpage_points') as [$t, $x])<div><h3>{{ $t }}</h3><p>{{ $x }}</p></div>@endforeach</div></section>@endif
<section class="wrap sec" id="prices"><div class="hubcall"><div><h2>What it costs</h2><p>Material from our store is added to your bill. Your own material costs nothing extra.</p></div>@include('site.hub-prices')</div></section>
@if ($c->hubpage_care_title || $c->hubpage_care_text)<section class="wrap sec last care"><h2>{{ $c->hubpage_care_title }}</h2><div><p>{{ $c->hubpage_care_text }}</p>@if ($chat)<a class="btn" href="{{ $chat }}">{{ $ask }}</a>@endif</div></section>@else<div class="last"></div>@endif
@endsection
