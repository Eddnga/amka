@extends('site.layout')
@section('title', 'Newsletter | ' . $c->shop_name)
@section('canonical', route('home'))
@push('head')<meta name="robots" content="noindex">@endpush
@section('content')
<section class="wrap sec last thanks">@if ($s->left_at)<h1>You have left the list</h1><p>{{ $s->email }} will not get our newsletter any more.</p><a class="btn" href="{{ route('shop') }}">Visit the shop</a>
@else<h1>Leave the newsletter?</h1><p>We will stop sending it to {{ $s->email }}.</p><form method="post" action="{{ route('newsletter.leave', $s->token) }}"><button class="btn">Yes, unsubscribe me</button></form>@endif</section>
@endsection
