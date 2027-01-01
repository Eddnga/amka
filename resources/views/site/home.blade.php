@extends('site.layout')
@push('head')
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'Store', 'name' => $c->shop_name, 'url' => route('home'), 'logo' => asset('images/logo.png'), 'image' => $c->image('share_image'), 'telephone' => $c->phone, 'email' => $c->contact_email, 'parentOrganization' => ['@type' => 'NGO', 'name' => 'Rebirth of a Queen', 'url' => $c->main_site]], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endpush
@section('content')
<section class="hero">
    <div>
        <h1>{{ $c->hero_title }}</h1>
        <p>{{ $c->hero_text }}</p>
        <a class="btn teal" href="{{ route('shop') }}">{{ $c->hero_button }}</a>
    </div>
    <img src="{{ $c->image('hero_image') }}" alt="Handmade products by {{ $c->shop_name }}" fetchpriority="high">
</section>
@if ($categories->isNotEmpty())
<nav class="cats wrap" aria-label="Categories">@foreach ($categories as $cat)<a href="{{ route('shop', ['category' => $cat->slug]) }}">{{ $cat->name }}</a>@endforeach</nav>
@endif
<section class="sec wrap">
    <div class="head"><h2>{{ $c->featured_title }}</h2>@if ($featured->isNotEmpty())<a href="{{ route('shop') }}">See everything</a>@endif</div>
    @if ($featured->isNotEmpty())
        <div class="grid">@foreach ($featured as $p)@include('site.card')@endforeach</div>
    @else
        <p class="empty">New pieces are on their way. Message us on WhatsApp to ask what is ready.</p>
    @endif
</section>
<section class="story" id="story">
    <img src="{{ $c->image('story_image') }}" alt="Trainees working at a sewing machine" loading="lazy">
    <div><h2>{{ $c->story_title }}</h2><p>{{ $c->story_text }}</p>
    @if ($c->main_site)<a class="btn line" href="{{ $c->main_site }}">Visit Rebirth of a Queen</a>@endif</div>
</section>
<section class="sec wrap custom" id="custom">
    <div><h2>{{ $c->custom_title }}</h2><p>{{ $c->custom_text }}</p></div>
    @if ($c->whatsappUrl())<a class="btn" href="{{ $c->whatsappUrl($c->custom_message) }}">Ask on WhatsApp</a>@endif
</section>
@endsection
