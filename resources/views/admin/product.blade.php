@extends('admin.layout')
@section('title', $product->name ?? 'New product')
@section('content')
@php
    $full = auth()->user()->can_do('production');
    $vars = old('variants', $product->exists ? $product->variants->map(fn ($v) => ['id' => $v->id, 'name' => $v->name, 'sku' => $v->sku, 'price' => $v->price])->all() : [['name' => '', 'sku' => '', 'price' => '']]);
    $recipe = old('recipe', $product->exists ? $product->recipe->map(fn ($r) => ['material_id' => $r->material_id, 'qty' => $r->qty])->all() : []);
    $was = fn ($k) => old('_token') ? (bool) old($k) : (bool) $product->$k;
@endphp
<div class="bar"><h1>{{ $product->name ?? 'New product' }}</h1>@if ($product->exists)<div class="acts"><a class="btn alt" href="{{ route('product', $product) }}" target="_blank">See it in the shop</a>@if ($full)<a class="btn alt" href="{{ route('admin.batches', ['variant' => $product->variants->first()?->id, 'qty' => 1]) }}">Make more</a>@endif</div>@endif</div>
<form id="pf" method="post" enctype="multipart/form-data" action="{{ ! $full ? route('admin.products.words', $product) : ($product->exists ? route('admin.products.update', $product) : route('admin.products.store')) }}" class="wide">@csrf @if ($product->exists)@method('PUT')@endif
<div class="stack">
<section class="card"><h2>What customers see</h2>
<label class="f">Name<input name="name" value="{{ old('name', $product->name) }}" required maxlength="160"></label>
<label class="f">One line about it<input name="summary" value="{{ old('summary', $product->summary) }}" maxlength="300"></label>
<label class="f">Description<textarea name="description" style="min-height:130px">{{ old('description', $product->description) }}</textarea></label>
<label class="f">Materials and care<textarea name="materials_care" maxlength="500">{{ old('materials_care', $product->materials_care) }}</textarea></label>
</section>
<section class="card"><h2>Photos</h2>
@if ($product->photos)<div class="photos">@foreach ($product->photos as $ph)<label><input type="checkbox" name="keep[]" value="{{ $ph }}" checked aria-label="Keep this photo"><img src="{{ \App\Support\Media::url($ph) }}" alt=""></label>@endforeach</div><p class="soft">Untick a photo to remove it when you save. The first one is the main photo.</p>@endif
<label class="f">Add photos<small>Up to 8, 6 MB each. Portrait photos look best.</small><input type="file" name="photos[]" multiple accept="image/jpeg,image/png,image/webp"></label></section>
@if ($full)
<section class="card"><div><h2>Sizes, colours or types</h2><p class="soft">Leave one line with no name if it comes in only one kind. The code is what you scan or search in the POS.</p></div>
@foreach ($vars as $i => $v)<div class="rowline">@if (! empty($v['id']))<input type="hidden" name="variants[{{ $i }}][id]" value="{{ $v['id'] }}">@endif<label class="f">Name<input name="variants[{{ $i }}][name]" value="{{ ($v['name'] ?? '') === 'Standard' ? '' : $v['name'] ?? '' }}" placeholder="e.g. Large" maxlength="80"></label><label class="f">Code<input name="variants[{{ $i }}][sku]" value="{{ $v['sku'] ?? '' }}" placeholder="Automatic" maxlength="40"></label><label class="f">Own price<input type="number" step="any" min="0" name="variants[{{ $i }}][price]" value="{{ $v['price'] ?? '' }}" placeholder="Same"></label><button type="button" class="x" data-remove aria-label="Remove line">{!! \App\Support\Icons::admin('x') !!}</button></div>@endforeach
<template id="vt"><div class="rowline"><label class="f">Name<input name="variants[__i__][name]" maxlength="80"></label><label class="f">Code<input name="variants[__i__][sku]" placeholder="Automatic" maxlength="40"></label><label class="f">Own price<input type="number" step="any" min="0" name="variants[__i__][price]" placeholder="Same"></label><button type="button" class="x" data-remove aria-label="Remove line">{!! \App\Support\Icons::admin('x') !!}</button></div></template>
<div><button type="button" class="btn alt" data-add="vt">Add a size or colour</button></div></section>
<section class="card"><div><h2>Recipe: what one piece needs</h2><p class="soft">When you start a batch, these materials are taken from the store automatically.</p></div>
@if ($materials->isEmpty())<p>Add your materials first, in <a href="{{ route('admin.materials') }}">Materials</a>.</p>@else
@foreach ($recipe as $i => $r)<div class="rowline"><label class="f" style="flex:2 1 0">Material<select name="recipe[{{ $i }}][material_id]">@foreach ($materials as $m)<option value="{{ $m->id }}" @selected($m->id == ($r['material_id'] ?? 0))>{{ $m->name }} ({{ $m->unit }})</option>@endforeach</select></label><label class="f">Amount<input type="number" step="any" min="0" name="recipe[{{ $i }}][qty]" value="{{ $r['qty'] ?? '' }}"></label><button type="button" class="x" data-remove aria-label="Remove line">{!! \App\Support\Icons::admin('x') !!}</button></div>@endforeach
<template id="rt"><div class="rowline"><label class="f" style="flex:2 1 0">Material<select name="recipe[__i__][material_id]">@foreach ($materials as $m)<option value="{{ $m->id }}">{{ $m->name }} ({{ $m->unit }})</option>@endforeach</select></label><label class="f">Amount<input type="number" step="any" min="0" name="recipe[__i__][qty]"></label><button type="button" class="x" data-remove aria-label="Remove line">{!! \App\Support\Icons::admin('x') !!}</button></div></template>
<div><button type="button" class="btn alt" data-add="rt">Add a material</button></div>@endif</section>
@endif
</div>
<div class="stack">
@if ($full)<section class="card"><h2>Price</h2><label class="f">Price (KSh)<input type="number" step="any" min="0" name="price" value="{{ old('price', $product->price) }}" required></label><label class="f">Old price<small>Shown crossed out, for an offer</small><input type="number" step="any" min="0" name="old_price" value="{{ old('old_price', $product->old_price) }}"></label></section>@endif
<section class="card"><h2>In the shop</h2>
<label class="f">Category<select name="category_id"><option value="">None</option>@foreach ($categories as $cat)<option value="{{ $cat->id }}" @selected(old('category_id', $product->category_id) == $cat->id)>{{ $cat->name }}</option>@endforeach</select></label>
@if ($full)<label class="check"><input type="checkbox" name="published" value="1" @checked($was('published'))>Show it in the shop</label>@endif
<label class="check"><input type="checkbox" name="featured" value="1" @checked($was('featured'))>Feature it on the home page</label>
@if ($full)<label class="check"><input type="checkbox" name="made_to_order" value="1" @checked($was('made_to_order'))>Can be ordered when none is in stock</label>
<div class="g2"><label class="f">Warn when stock is<input type="number" min="0" name="low_stock" value="{{ old('low_stock', $product->low_stock) }}" required></label><label class="f">Position<input type="number" min="0" name="sort" value="{{ old('sort', $product->sort ?? 0) }}"></label></div>@endif</section>
@if ($full && $product->exists)<section class="card"><h2>Stock</h2>@foreach ($product->variants as $v)<div class="bar"><span>{{ $v->name }}<br><b>{{ qty($v->stock) }} pcs</b></span><button type="button" class="btn alt" data-open="stock" data-action="{{ route('admin.variants.stock', $v) }}" data-fill="{{ json_encode(['what' => $v->label() . ', ' . qty($v->stock) . ' in stock now']) }}">Correct</button></div>@endforeach<p class="soft">Finished batches add stock and sales take it off by themselves.</p></section>@endif
<button class="btn" form="pf">Save product</button>
@if ($full && $product->exists)<button class="btn red" form="df">Remove product</button>@endif
</div></form>
@if ($full && $product->exists)<form id="df" method="post" action="{{ route('admin.products.destroy', $product) }}" data-confirm="Remove {{ $product->name }} from the shop and the POS? Old orders keep it.">@csrf @method('DELETE')</form>
<x-modal id="stock" title="Correct stock"><form method="post" action="">@csrf<p data-text="what"></p><div class="g2"><label class="f">Change<small>5 adds, -2 takes away</small><input type="number" name="change" required></label><label class="f">Why<small>&nbsp;</small><select name="reason"><option value="opening">Already had these</option><option value="count">Count correction</option><option value="damaged">Damaged or lost</option><option value="gift">Gift or sample</option></select></label></div><label class="f">What one costs to make<small>Only when adding. Used to work out profit.</small><input type="number" step="any" min="0" name="unit_cost"></label><label class="f">Note<input name="note" maxlength="300"></label><button class="btn">Save</button></form></x-modal>@endif
@endsection
