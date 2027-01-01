@extends('admin.layout')
@section('title', 'Shop content')
@section('content')
<form method="post" enctype="multipart/form-data" action="{{ route('admin.content.update') }}" class="stack">@csrf
<div class="bar" style="position:sticky;top:68px;background:var(--bg);padding:10px 0;z-index:2"><h1>Shop content</h1><div class="acts"><a class="btn alt" href="{{ route('home') }}" target="_blank">View shop</a><button class="btn">Save changes</button></div></div>
<div class="cols" style="grid-template-columns:repeat(auto-fit,minmax(min(100%,440px),1fr))">
@foreach ($fields as $group => $list)<section class="card"><h2>{{ $group }}</h2>@foreach ($list as $key => [$label, $type])
@if ($type === 'image')<div class="f" style="display:grid;gap:8px"><img src="{{ $c->image($key) }}" alt="" style="max-height:130px;max-width:100%;border-radius:6px;justify-self:start"><label class="f">{{ $label }}<input type="file" name="{{ $key }}" accept="image/jpeg,image/png,image/webp"></label></div>
@else<label class="f">{{ $label }}@if (in_array($type, ['textarea', 'list']))<textarea name="{{ $key }}">{{ old($key, $c->get($key)) }}</textarea>@else<input type="{{ $type }}" name="{{ $key }}" value="{{ old($key, $c->get($key)) }}">@endif</label>@endif
@endforeach</section>@endforeach</div></form>
@endsection
