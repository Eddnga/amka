<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>@yield('title', $c->seo_title)</title>
<meta name="description" content="@yield('description', $c->seo_description)">
<link rel="canonical" href="@yield('canonical', url()->current())">
<meta property="og:site_name" content="{{ $c->shop_name }}">
<meta property="og:title" content="@yield('title', $c->seo_title)">
<meta property="og:description" content="@yield('description', $c->seo_description)">
<meta property="og:image" content="@yield('image', $c->image('share_image'))">
<meta property="og:type" content="website">
<meta name="twitter:card" content="summary_large_image">
<meta name="theme-color" content="#8042a3">
<link rel="icon" href="{{ asset('images/icon-512.png') }}"><link rel="apple-touch-icon" href="{{ asset('images/icon-512.png') }}">
<link rel="preload" href="{{ asset('fonts/bodoni.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="{{ asset('css/site.css') }}?v={{ @filemtime(public_path('css/site.css')) }}">
@stack('head')
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<header class="top">
    <a class="brand" href="{{ route('home') }}"><img src="{{ asset('images/mark.png') }}" alt="" width="45" height="52">{{ $c->shop_name }}</a>
    <nav aria-label="Main">
        <a href="{{ route('shop') }}" @if (request()->routeIs('shop', 'product')) aria-current="page" @endif>Shop</a>
        <a href="{{ route('home') }}#story">Our story</a>
        <a href="{{ route('home') }}#custom">Custom orders</a>
        @if ($c->main_site)<a href="{{ $c->main_site }}">Rebirth of a Queen</a>@endif
    </nav>
    <a class="bag" href="{{ route('basket') }}">Basket <b>{{ $cartCount }}</b></a>
</header>
@if (session('status'))<p class="note" role="status">{{ session('status') }}</p>@endif
<main id="main">@yield('content')</main>
<footer>
    <div class="in">
        <img src="{{ asset('images/logo-teal.png') }}" alt="{{ $c->shop_name }}" width="150" height="150" loading="lazy">
        <div>
            @if ($c->telUrl())<a href="{{ $c->telUrl() }}">{{ $c->phone }}</a>@endif
            @if ($c->contact_email)<a href="mailto:{{ $c->contact_email }}">{{ $c->contact_email }}</a>@endif
            @if ($c->whatsappUrl())<a href="{{ $c->whatsappUrl() }}">WhatsApp</a>@endif
        </div>
        <div>
            <a href="{{ route('shop') }}">Shop</a>
            @if ($c->main_site)<a href="{{ $c->main_site }}">Rebirth of a Queen</a>@endif
        </div>
        <div>@foreach ($c->socials() as $name => $url)<a href="{{ $url }}" rel="noopener">{{ $name }}</a>@endforeach</div>
    </div>
    <small>© {{ date('Y') }} {{ $c->shop_name }}, a social enterprise of Rebirth of a Queen.</small>
</footer>
@stack('scripts')
</body>
</html>
