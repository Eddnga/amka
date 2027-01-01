@extends('site.layout')
@section('title', 'Blog | ' . $c->shop_name)
@section('description', 'Stories, news and how things are made at ' . $c->shop_name . ' in Kenya.')
@section('canonical', $posts->currentPage() > 1 ? route('blog', ['page' => $posts->currentPage()]) : route('blog'))
@section('content')
<section class="wrap sec last"><div class="head"><h1>{{ $c->blog_title }}</h1></div>
@if ($posts->isEmpty())<div class="empty"><p>The first story is on its way.</p><a class="btn" href="{{ route('shop') }}">See the shop</a></div>@else
<div class="stories {{ $posts->currentPage() === 1 ? 'lead' : '' }}">@foreach ($posts as $post)@include('site.post-card')@endforeach</div>
@if ($posts->hasPages())<nav class="pager" aria-label="Pages">@if (! $posts->onFirstPage())<a class="btn ghost" href="{{ $posts->previousPageUrl() }}">Newer</a>@endif<span>Page {{ $posts->currentPage() }} of {{ $posts->lastPage() }}</span>@if ($posts->hasMorePages())<a class="btn ghost" href="{{ $posts->nextPageUrl() }}">Older</a>@endif</nav>@endif @endif</section>
@endsection
