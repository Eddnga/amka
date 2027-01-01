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
@if ($code = $c->code('google_verification'))<meta name="google-site-verification" content="{{ $code }}">@endif
@if ($code = $c->code('bing_verification'))<meta name="msvalidate.01" content="{{ $code }}">@endif
<meta name="theme-color" content="#8042a3">
<link rel="icon" href="{{ $c->image('site_icon') }}"><link rel="apple-touch-icon" href="{{ $c->image('site_icon') }}">
<link rel="preload" href="{{ asset('fonts/bricolage.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="{{ asset('css/site.css') }}?v={{ @filemtime(public_path('css/site.css')) }}">
@stack('head')
@if (($ga = $c->gaId()) && ! auth()->check())<script async src="https://www.googletagmanager.com/gtag/js?id={{ $ga }}"></script><script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag('js',new Date());gtag('config',@json($ga));</script>@endif
</head>
@php $ico = fn ($n, $z = 22) => \App\Support\Icons::admin($n, $z); @endphp
<body @yield('body')>
<a class="skip" href="#main">Skip to content</a>
<div class="strip"><div class="wrap"><span>{{ $c->strip_text }}</span><span>@if ($c->telUrl())<a href="{{ $c->telUrl() }}">{{ $c->phone }}</a>@endif</span></div></div>
<header class="top"><div class="wrap">
    <a class="brand" href="{{ route('home') }}"><img src="{{ $c->image('logo_mark') }}" alt="" width="43" height="50">{{ $c->shop_name }}</a>
    <form class="find" action="{{ route('shop') }}" role="search"><input type="search" name="q" value="{{ request()->routeIs('shop') ? request('q') : '' }}" placeholder="Search bags, belts, aprons" aria-label="Search products" maxlength="80"><button aria-label="Search">{!! $ico('search') !!}</button></form>
    <div class="tools">
        <a class="ic saved" href="{{ route('saved') }}" data-saved="{{ route('saved') }}" aria-label="Saved">{!! $ico('heart') !!}<span>Saved</span><b data-count="saved" hidden></b></a>
        <a class="ic" href="{{ route('basket') }}" aria-label="Basket">{!! $ico('bag') !!}<span>Basket</span><b data-count="basket" @if (! $cartCount) hidden @endif>{{ $cartCount }}</b></a>
    </div></div>
    <nav class="wrap cats" aria-label="Shop by category">
        <a href="{{ route('shop') }}" @if (request()->routeIs('shop') && ! request('category')) aria-current="page" @endif>All products</a>
        @foreach ($navCategories as $n)<a href="{{ route('shop', ['category' => $n->slug]) }}" @if (request('category') === $n->slug) aria-current="page" @endif>{{ $n->name }}</a>@endforeach
        @if ($c->hubpage_title)<a href="{{ route('hub') }}" @if (request()->routeIs('hub')) aria-current="page" @endif>For designers</a>@endif <a href="{{ route('home') }}#custom">Custom orders</a><a href="{{ route('home') }}#story">Our story</a>@if ($hasBlog)<a href="{{ route('blog') }}" @if (request()->routeIs('blog*')) aria-current="page" @endif>Blog</a>@endif
        @if ($c->main_site)<a href="{{ $c->main_site }}">Rebirth of a Queen</a>@endif
    </nav>
</header>
@if (session('status'))<div class="note" role="status"><div class="wrap">{{ session('status') }}</div></div>@endif
<main id="main">@yield('content')</main>
<div class="band" aria-hidden="true"></div>
<footer>
@if ($c->newsletter_title)<section class="join" id="newsletter"><div class="wrap"><div><h2>{{ $c->newsletter_title }}</h2><p>{{ $c->newsletter_text }}</p></div>
@if (session('joined'))<p class="yes" role="status">{{ session('joined') }}</p>@else<form method="post" action="{{ route('subscribe') }}">@csrf<div class="hp" aria-hidden="true"><label>Leave empty<input name="website" tabindex="-1" autocomplete="off"></label></div><label class="sr" for="join-email">Your email</label><input id="join-email" type="email" name="email" required maxlength="160" autocomplete="email" placeholder="Your email" value="{{ $errors->newsletter->any() ? old('email') : '' }}" @if ($errors->newsletter->any()) aria-invalid="true" aria-describedby="join-oops" @endif><button class="btn sun">Subscribe</button>@if ($errors->newsletter->any())<p id="join-oops" role="alert">{{ $errors->newsletter->first() }}</p>@endif</form>@endif</div></section>@endif
@if ($c->scroll_1 || $c->scroll_2)
@php $star = '<svg viewBox="0 0 40 40" aria-hidden="true"><path d="M20 0l6 14 14 6-14 6-6 14-6-14L0 20l14-6z"/></svg>'; @endphp
<div class="roll" aria-hidden="true"><div>@for ($i = 0; $i < 4; $i++)<span>@if ($c->scroll_1)<b>{{ $c->scroll_1 }}</b>{!! $star !!}@endif @if ($c->scroll_2)<em>{{ $c->scroll_2 }}</em>{!! $star !!}@endif</span>@endfor</div></div>
@endif
<div class="wrap"><div class="in">
    <div><img src="{{ $c->image('logo_footer') }}" alt="{{ $c->shop_name }}" width="132" height="132" loading="lazy"></div>
    <div><h2>Shop</h2><a href="{{ route('shop') }}">All products</a>@foreach ($navCategories->take(5) as $n)<a href="{{ route('shop', ['category' => $n->slug]) }}">{{ $n->name }}</a>@endforeach</div>
    <div><h2>About</h2>@if ($c->hubpage_title)<a href="{{ route('hub') }}">For designers</a>@endif <a href="{{ route('home') }}#story">Our story</a><a href="{{ route('home') }}#custom">Custom orders</a><a href="{{ route('home') }}#answers">Quick answers</a>@if ($hasBlog)<a href="{{ route('blog') }}">Blog</a>@endif @if ($c->main_site)<a href="{{ $c->main_site }}">Rebirth of a Queen</a>@endif</div>
    <div><h2>Talk to us</h2>@if ($c->whatsappUrl())<a href="{{ $c->whatsappUrl() }}">WhatsApp</a>@endif @if ($c->telUrl())<a href="{{ $c->telUrl() }}">{{ $c->phone }}</a>@endif @if ($c->contact_email)<a href="mailto:{{ $c->contact_email }}">{{ $c->contact_email }}</a>@endif @foreach ($c->socials() as $name => $url)<a href="{{ $url }}" rel="noopener">{{ $name }}</a>@endforeach @if ($c->place())<p>@if ($c->map_link)<a href="{{ $c->map_link }}" rel="noopener">{{ $c->place() }}</a>@else{{ $c->place() }}@endif</p>@endif @foreach ($c->hours() as $h)<p>{{ $h }}</p>@endforeach @if ($c->google_review_url)<a href="{{ $c->google_review_url }}" rel="noopener">Review us on Google</a>@endif</div>
</div><small>© {{ date('Y') }} {{ $c->shop_name }}, a social enterprise of Rebirth of a Queen.</small></div></footer>
<nav class="tabbar" aria-label="Quick menu">
    <a href="{{ route('home') }}" @if (request()->routeIs('home')) aria-current="page" @endif>{!! $ico('home') !!}Home</a>
    <a href="{{ route('shop') }}" @if (request()->routeIs('shop', 'product')) aria-current="page" @endif>{!! $ico('grid') !!}Shop</a>
    <a href="{{ route('saved') }}" data-saved="{{ route('saved') }}" @if (request()->routeIs('saved')) aria-current="page" @endif>{!! $ico('heart') !!}Saved<b data-count="saved" hidden></b></a>
    <a href="{{ route('basket') }}" @if (request()->routeIs('basket')) aria-current="page" @endif>{!! $ico('bag') !!}Basket<b data-count="basket" @if (! $cartCount) hidden @endif>{{ $cartCount }}</b></a>
</nav>
<div class="toast" id="toast" role="status"><span></span><a class="btn sun" href="{{ route('basket') }}" hidden>View basket</a></div>
<script src="{{ asset('js/site.js') }}?v={{ @filemtime(public_path('js/site.js')) }}" defer></script>
@stack('scripts')
</body>
</html>
