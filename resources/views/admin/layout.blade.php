<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title') · {{ $c->shop_name }}</title>
<link rel="icon" href="{{ $c->image('site_icon') }}">
<link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ @filemtime(public_path('css/admin.css')) }}">
@stack('head')</head>
@php $limits = \App\Support\Media::limits(); @endphp
<body data-file="{{ $limits['file'] }}" data-all="{{ $limits['all'] }}" @if (session('pop')) data-pop-now="{{ session('pop') }}" @endif>
@php
    $u = auth()->user();
    $new = $u->can_do('cashier') ? \App\Models\Order::where('status', 'new')->count() : 0;
    $nav = [
        '' => [['admin.home', 'Today', 'home', []]],
        'Sell' => [['admin.pos', 'POS', 'grid', ['cashier']], ['admin.orders', 'Orders', 'inbox', ['cashier']]],
        'Make' => [['admin.batches', 'Production', 'bolt', ['production']], ['admin.materials', 'Materials', 'layers', ['production', 'store']], ['admin.trace', 'Trace', 'search', ['production']]],
        'Hub' => [['admin.hub', 'Designer hub', 'scissors', ['cashier', 'production', 'store']]],
        'Store' => [['admin.inventory', 'Inventory', 'briefcase', []], ['admin.deliveries', 'Deliveries', 'truck', ['store', 'production']], ['admin.inventory.desk', 'Store desk', 'pen', ['store', 'production'], 1]],
        'Shop' => [['admin.products.index', 'Products', 'box', ['production', 'editor']], ['admin.content', 'Shop content', 'type', ['editor']], ['admin.blog', 'Blog', 'edit', ['editor']], ['admin.newsletters', 'Newsletter', 'mail', ['editor']]],
        'Manage' => [['admin.reports', 'Reports', 'chart', ['admin']], ['admin.insights', 'Visitor insights', 'globe', ['admin']], ['admin.users', 'People', 'users', ['admin']], ['admin.settings', 'Site settings', 'settings', ['admin']]],
    ];
    $nav = array_filter(array_map(fn ($g) => array_filter($g, fn ($i) => ! $i[3] || $u->can_do(...$i[3])), $nav));
    $asks = $u->can_do('store', 'production') ? \App\Models\InventoryRequest::where('status', 'waiting')->count() : 0;
    $on = fn ($r) => match ($r) {
        'admin.newsletters' => request()->routeIs('admin.newsletters*', 'admin.subscribers*'),
        'admin.inventory' => request()->routeIs('admin.inventory*'),
        default => request()->routeIs($r, str_replace('.index', '', $r) . '.*'),
    };
    $ico = fn ($n, $z = 20) => \App\Support\Icons::admin($n, $z);
@endphp
<div class="app">
<aside class="side" id="side">
    <a class="logo" href="{{ route('admin.home') }}"><img src="{{ $c->image('logo_mark') }}" alt="">{{ $c->shop_name }}</a>
    @foreach ($nav as $group => $links)
        @if ($group)<h2>{{ $group }}</h2>@endif
        @foreach ($links as $l)@php [$r, $label, $icon] = $l; @endphp
<a class="nav" @if (! empty($l[4])) data-pop @endif href="{{ route($r) }}" @if ($on($r)) aria-current="page" @endif>{!! $ico($icon) !!}{{ $label }}@if ($r === 'admin.orders' && $new)<b>{{ $new }}</b>@endif @if ($r === 'admin.inventory' && $asks)<b>{{ $asks }}</b>@endif</a>@endforeach
    @endforeach
    <div class="gap"></div>
    <a class="nav" href="{{ route('home') }}" target="_blank">{!! \App\Support\Icons::admin('external') !!}View shop</a>
    <button class="nav" data-open="my-password">{!! \App\Support\Icons::admin('key') !!}My password</button>
    <form method="post" action="{{ route('admin.logout') }}">@csrf<button class="nav">{!! \App\Support\Icons::admin('logout') !!}Sign out</button></form>
</aside>
<div style="min-width:0">
<div class="topbar">
    @if ($u->can_do('cashier'))<form action="{{ route('admin.orders') }}" role="search"><input type="search" name="q" value="{{ request()->routeIs('admin.orders') ? request('q') : '' }}" placeholder="Find an order, name or phone" aria-label="Find an order"><button aria-label="Search">{!! $ico('search') !!}</button></form>@endif
    <div class="me"><span>{{ $u->name }}<small>{{ \Illuminate\Support\Str::before(\App\Models\User::ROLES[$u->role] ?? '', ' (') }}</small></span><i aria-hidden="true">{{ mb_strtoupper(mb_substr($u->name, 0, 1)) }}</i></div>
</div>
<main class="main">
    @if (session('status'))<p class="flash" role="status">{{ session('status') }}</p>@endif
    @if ($errors->any())<div class="flash bad" role="alert">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif
    @yield('content')
</main></div>
</div>
<nav class="tabbar" aria-label="Quick menu">
    @foreach (collect($nav)->flatten(1)->take(4) as $l)@php [$r, $label, $icon] = $l; @endphp
<a @if (! empty($l[4])) data-pop @endif href="{{ route($r) }}" @if ($on($r)) aria-current="page" @endif>{!! $ico($icon, 22) !!}{{ $label }}</a>@endforeach
    <button type="button" data-menu>{!! $ico('menu', 22) !!}More</button>
</nav>
<x-modal id="my-password" title="Change my password">
    <form method="post" action="{{ route('admin.password') }}">@csrf
        <label class="f">Password now<input type="password" name="current_password" required autocomplete="current-password"></label>
        <label class="f">New password<small>10 characters or more</small><input type="password" name="password" required minlength="10" autocomplete="new-password"></label>
        <label class="f">New password again<input type="password" name="password_confirmation" required autocomplete="new-password"></label>
        <button class="btn">Change password</button></form>
</x-modal>
<dialog id="pop" aria-labelledby="pop-t"></dialog>
@foreach (['send', ...($u->can_do('store', 'production') ? ['deliver', 'desk'] : []), ...($u->can_do('editor') ? ['blog'] : [])] as $f)<script src="{{ asset("js/$f.js") }}?v={{ @filemtime(public_path("js/$f.js")) }}"></script>@endforeach
<script src="{{ asset('js/admin.js') }}?v={{ @filemtime(public_path('js/admin.js')) }}"></script>
@stack('scripts')
</body></html>
