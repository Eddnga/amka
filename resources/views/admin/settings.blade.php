@extends('admin.layout')
@section('title', 'Site settings')
@section('content')
<div class="bar"><div><h1>Site settings</h1><p class="soft">Who the shop is, how orders reach you, and how it looks on Google.</p></div>@if ($section === 'Orders and contact')<form method="post" action="{{ route('admin.settings.testmail') }}">@csrf<button class="btn alt">Send a test email</button></form>@endif</div>
<nav class="tabs" aria-label="Settings">@foreach ($sections as $s)<a href="{{ route('admin.settings', ['section' => $s]) }}" @if ($s === $section) aria-current="page" @endif>{{ $s }}</a>@endforeach</nav>
<form class="card settings" method="post" action="{{ route('admin.settings.update') }}" data-send>@csrf<input type="hidden" name="section" value="{{ $section }}">
@foreach ($fields as $key => [$label, $type, $default])
@if ($type === 'image')<div class="logo-row"><span class="{{ $key === 'logo_footer' ? 'dark' : '' }}"><img src="{{ $c->image($key) }}" alt="{{ $label }} now"></span><div><label class="f">{{ $label }}<input type="file" name="{{ $key }}" accept="image/jpeg,image/png,image/webp"></label>@if ($c->get($key) !== $default)<label class="check"><input type="checkbox" name="original_{{ $key }}" value="1">Go back to the original</label>@endif</div></div>
@else<label class="f">{{ $label }}@if (in_array($type, ['textarea', 'list']))<textarea name="{{ $key }}">{{ $c->get($key) }}</textarea>@else<input type="{{ $type }}" name="{{ $key }}" value="{{ $c->get($key) }}">@endif</label>@endif
@endforeach
@if ($section === 'Google and sharing')<p class="soft">Sitemap to give to Google Search Console: <b>{{ route('sitemap') }}</b></p>@endif
<p class="oops red" role="alert" hidden></p><div><button class="btn" data-save>Save</button></div></form>
@endsection
