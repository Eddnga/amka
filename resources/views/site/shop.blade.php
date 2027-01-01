@extends('site.layout')
@section('title', ($category ? $category->name : 'Shop') . ' | ' . $c->shop_name)
@section('description', ($category ? $category->name . ' handmade by ' : 'Everything handmade by ') . $c->shop_name . ' in Kenya. Order on WhatsApp or by email.')
@section('canonical', $category ? route('shop', ['category' => $category->slug]) : route('shop'))
@section('content')
<div class="wrap">
    <nav class="cats" aria-label="Categories">
        <a href="{{ route('shop') }}" @if (! $category) aria-current="page" @endif>Everything</a>
        @foreach ($categories as $cat)<a href="{{ route('shop', ['category' => $cat->slug]) }}" @if ($category?->id === $cat->id) aria-current="page" @endif>{{ $cat->name }}</a>@endforeach
    </nav>
</div>
<section class="wrap" style="padding-block:40px clamp(64px,8vw,112px)">
    <div class="head">
        <h1 style="font-size:clamp(38px,5vw,68px)">{{ $category->name ?? 'The collection' }}</h1>
        <form class="tools" method="get" action="{{ route('shop') }}">
            @if ($category)<input type="hidden" name="category" value="{{ $category->slug }}">@endif
            <input type="search" name="q" value="{{ $q }}" placeholder="Search" aria-label="Search products">
            <select name="sort" aria-label="Sort by" onchange="this.form.submit()">
                @foreach (['' => 'Our picks', 'new' => 'Newest', 'low' => 'Price: low to high', 'high' => 'Price: high to low'] as $k => $l)<option value="{{ $k }}" @selected(request('sort', '') == $k)>{{ $l }}</option>@endforeach
            </select>
            <button class="btn line">Search</button>
        </form>
    </div>
    @if ($products->isEmpty())
        <div class="empty"><p>{{ $q !== '' ? "Nothing matches “{$q}”." : 'Nothing here yet. New pieces are on their way.' }}</p>@if ($q !== '' || $category)<a class="btn line" href="{{ route('shop') }}">See everything</a>@endif</div>
    @else
        <div class="grid">@foreach ($products as $p)@include('site.card')@endforeach</div>
        @if ($products->hasPages())
        <nav class="pager" aria-label="Pages">
            @if (! $products->onFirstPage())<a class="btn line" href="{{ $products->previousPageUrl() }}">Previous</a>@endif
            <span>Page {{ $products->currentPage() }} of {{ $products->lastPage() }}</span>
            @if ($products->hasMorePages())<a class="btn line" href="{{ $products->nextPageUrl() }}">Next</a>@endif
        </nav>
        @endif
    @endif
</section>
@endsection
