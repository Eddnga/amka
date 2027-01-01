<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title') · {{ $c->shop_name }}</title>
<link rel="icon" href="{{ asset('images/icon-512.png') }}">
<link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ @filemtime(public_path('css/admin.css')) }}">
@stack('head')</head>
<body>
@php
    $u = auth()->user();
    $new = $u->can_do('cashier') ? \App\Models\Order::where('status', 'new')->count() : 0;
    $nav = [
        ['admin.home', 'Today', 'home', []], ['admin.pos', 'POS', 'grid', ['cashier']], ['admin.orders', 'Orders', 'inbox', ['cashier']],
        ['admin.products.index', 'Products', 'box', ['production', 'editor']], ['admin.batches', 'Production', 'bolt', ['production']], ['admin.materials', 'Materials', 'briefcase', ['production']],
        ['admin.trace', 'Trace', 'search', ['production']], ['admin.reports', 'Reports', 'chart', ['admin']], ['admin.content', 'Shop content', 'type', ['editor']], ['admin.users', 'People', 'users', ['admin']],
    ];
@endphp
<div class="app">
<aside class="side" id="side">
    <a class="logo" href="{{ route('admin.home') }}"><img src="{{ asset('images/mark-teal.png') }}" alt="">{{ $c->shop_name }}</a>
    @foreach ($nav as [$r, $label, $icon, $roles])
        @if (! $roles || $u->can_do(...$roles))<a class="nav" href="{{ route($r) }}" @if (request()->routeIs($r, str_replace('.index', '', $r) . '.*')) aria-current="page" @endif>{!! \App\Support\Icons::admin($icon) !!}{{ $label }}@if ($r === 'admin.orders' && $new)<b>{{ $new }}</b>@endif</a>@endif
    @endforeach
    <div class="gap"></div>
    <a class="nav" href="{{ route('home') }}" target="_blank">{!! \App\Support\Icons::admin('external') !!}View shop</a>
    <button class="nav" data-open="my-password">{!! \App\Support\Icons::admin('key') !!}My password</button>
    <form method="post" action="{{ route('admin.logout') }}">@csrf<button class="nav">{!! \App\Support\Icons::admin('logout') !!}Sign out</button></form>
</aside>
<main class="main">
    <button class="btn alt menu-btn" data-menu>{!! \App\Support\Icons::admin('menu') !!}Menu</button>
    @if (session('status'))<p class="flash" role="status">{{ session('status') }}</p>@endif
    @if ($errors->any())<div class="flash bad" role="alert">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif
    @yield('content')
</main>
</div>
<x-modal id="my-password" title="Change my password">
    <form method="post" action="{{ route('admin.password') }}">@csrf
        <label class="f">Password now<input type="password" name="current_password" required autocomplete="current-password"></label>
        <label class="f">New password<small>10 characters or more</small><input type="password" name="password" required minlength="10" autocomplete="new-password"></label>
        <label class="f">New password again<input type="password" name="password_confirmation" required autocomplete="new-password"></label>
        <button class="btn">Change password</button></form>
</x-modal>
<script src="{{ asset('js/admin.js') }}?v={{ @filemtime(public_path('js/admin.js')) }}"></script>
@stack('scripts')
</body></html>
