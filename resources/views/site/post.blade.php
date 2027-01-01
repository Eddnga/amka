@extends('site.layout')
@php $by = $post->byline ?: $c->shop_name; $share = $post->photoPath() && ! preg_match('#^https?://#', $post->photoPath()) ? \App\Support\Media::share($post->photoPath()) : ($post->photoUrl() ?? $c->image('share_image')); @endphp
@section('title', $post->title . ' | ' . $c->shop_name)
@section('description', $post->summary())
@section('image', $share)
@push('head')
@unless ($post->isLive())<meta name="robots" content="noindex">@endunless
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'BlogPosting', 'headline' => $post->title, 'description' => $post->summary(), 'image' => $share, 'datePublished' => $post->goes_live_at?->toAtomString(), 'dateModified' => $post->updated_at->toAtomString(), 'author' => ['@type' => $post->byline ? 'Person' : 'Organization', 'name' => $by], 'publisher' => ['@type' => 'Organization', 'name' => $c->shop_name, 'logo' => ['@type' => 'ImageObject', 'url' => asset('images/logo.png')]], 'mainEntityOfPage' => route('blog.post', $post)], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endpush
@section('content')
@unless ($post->isLive())<div class="note bad"><div class="wrap">Only staff can see this page. {{ $post->live ? 'It goes on the site on ' . $post->goes_live_at->format('j F Y') . '.' : 'It is a draft.' }}</div></div>@endunless
<article class="article"><nav class="crumb" aria-label="You are here"><a href="{{ route('blog') }}">Blog</a></nav>
<h1>{{ $post->title }}</h1><p class="by">{{ $by }}, {{ $post->goes_live_at?->format('j F Y') }}, {{ $post->minutes() }} min read</p>
@if ($post->photo)<img class="main" src="{{ $post->photoUrl() }}" alt="">@endif
@if ($post->intro)<p class="intro">{{ $post->intro }}</p>@endif
<div class="writing">{!! $post->html() !!}</div>
<div class="after"><a class="btn wa" href="https://wa.me/?text={{ rawurlencode($post->title . ' ' . route('blog.post', $post)) }}" rel="noopener">{!! \App\Support\Icons::admin('whatsapp', 20) !!}Share on WhatsApp</a><a class="btn ghost" href="{{ route('shop') }}">Visit the shop</a></div></article>
@if ($more->isNotEmpty())<section class="wrap sec"><div class="head"><h2>More stories</h2><a href="{{ route('blog') }}">All stories</a></div><div class="stories">@foreach ($more as $post)@include('site.post-card')@endforeach</div></section>@endif
<div class="last"></div>
@endsection
