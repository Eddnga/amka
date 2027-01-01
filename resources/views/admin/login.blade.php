<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Sign in · {{ $c->shop_name }}</title><link rel="icon" href="{{ asset('images/icon-512.png') }}"><link rel="stylesheet" href="{{ asset('css/admin.css') }}"></head>
<body><main class="login"><form method="post" action="{{ route('admin.login') }}">@csrf
<img src="{{ asset('images/logo.png') }}" alt="{{ $c->shop_name }}" width="140" height="140"><h1>Karibu, sign in</h1>
@if ($errors->any())<p class="flash bad" role="alert">{{ $errors->first() }}</p>@endif
<label class="f">Email<input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"></label>
<label class="f">Password<input type="password" name="password" required autocomplete="current-password"></label>
<label class="check"><input type="checkbox" name="remember" value="1">Keep me signed in on this device</label>
<button class="btn">Sign in</button></form></main></body></html>
