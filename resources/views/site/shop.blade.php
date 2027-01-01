@extends('site.layout')
@section('title', ($category ? $category->name : 'Shop') . ' | ' . $c->shop_name)
@section('description', ($category ? $category->name . ' handmade by ' : 'Everything handmade by ') . $c->shop_name . ' in Kenya. Order on WhatsApp or by email.')
@section('canonical', $category ? route('shop', ['category' => $category->slug]) : route('shop'))
@section('content')
<section class="wrap sec last"><div class="head"><h1>{{ $q !== '' ? "Results for “{$q}”" : ($category->name ?? 'All products') }}</h1>
<form action="{{ route('shop') }}">@if ($category)<input type="hidden" name="category" value="{{ $category->slug }}">@endif @if ($q !== '')<input type="hidden" name="q" value="{{ $q }}">@endif
<select class="sel" name="sort" aria-label="Sort by" onchange="this.form.submit()">@foreach (['' => 'Our picks', 'new' => 'Newest first', 'low' => 'Price: low to high', 'high' => 'Price: high to low'] as $k => $l)<option value="{{ $k }}" @selected(request('sort', '') == $k)>{{ $l }}</option>@endforeach</select><noscript><button class="btn">Sort</button></noscript></form></div>
@if ($products->isEmpty())<div class="empty"><p>{{ $q !== '' ? 'Nothing matches that. Try a shorter word, or ask us.' : 'Nothing here yet. New pieces are on their way.' }}</p><div style="display:flex;gap:10px;flex-wrap:wrap"><a class="btn" href="{{ route('shop') }}">See all products</a>@if ($c->whatsappUrl())<a class="btn wa" href="{{ $c->whatsappUrl($q !== '' ? "Hello, do you have: {$q}?" : null) }}">Ask on WhatsApp</a>@endif</div></div>
@else<div class="grid">@foreach ($products as $p)@include('site.card')@endforeach</div>
@if ($products->hasPages())<nav class="pager" aria-label="Pages">@if (! $products->onFirstPage())<a class="btn ghost" href="{{ $products->previousPageUrl() }}">Previous</a>@endif<span>Page {{ $products->currentPage() }} of {{ $products->lastPage() }}</span>@if ($products->hasMorePages())<a class="btn ghost" href="{{ $products->nextPageUrl() }}">Next</a>@endif</nav>@endif @endif
</section>
@endsection
