@extends('site.layout')
@php
    $photos = array_map(\App\Support\Media::url(...), $product->photos ?? []);
    $left = $product->variants->mapWithKeys(fn ($v) => [$v->id => \App\Support\Cart::limit($v->setRelation('product', $product))]);
    $first = $product->variants->first(fn ($v) => $left[$v->id] > 0) ?? $product->variants->first();
@endphp
@section('title', $product->name . ' | ' . $c->shop_name)
@section('description', $product->summary ?: $product->name . ', handmade by ' . $c->shop_name . ' in Kenya.')
@if ($product->photo())@section('image', \App\Support\Media::share($product->photos[0]))@endif
@push('head')
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'Product', 'name' => $product->name, 'description' => $product->summary, 'image' => $photos, 'sku' => $first?->sku, 'brand' => ['@type' => 'Brand', 'name' => $c->shop_name],
    'offers' => ['@type' => 'Offer', 'url' => route('product', $product), 'priceCurrency' => 'KES', 'price' => $first?->price ?? $product->price, 'availability' => 'https://schema.org/' . ($product->stock() >= 1 ? 'InStock' : ($product->made_to_order ? 'PreOrder' : 'OutOfStock'))]], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endpush
@section('content')
@unless ($product->published)<p class="note bad">Only you can see this page. The product is hidden from the shop.</p>@endunless
<div class="wrap prod">
    <div class="gal">
        <div class="ph">@if ($photos)<img id="big" src="{{ $photos[0] }}" alt="{{ $product->name }}">@else<img class="none" src="{{ asset('images/mark.png') }}" alt="">@endif</div>
        @if (count($photos) > 1)<div class="thumbs">@foreach ($photos as $i => $src)<button type="button" data-src="{{ $src }}" aria-label="Photo {{ $i + 1 }}" aria-current="{{ $i ? 'false' : 'true' }}"><img src="{{ $src }}" alt=""></button>@endforeach</div>@endif
    </div>
    <div class="info">
        <div style="display:grid;gap:12px">
            @if ($product->category)<a href="{{ route('shop', ['category' => $product->category->slug]) }}">{{ $product->category->name }}</a>@endif
            <h1>{{ $product->name }}</h1>
            <p class="price"><span id="price">{{ money($first?->price ?? $product->price) }}</span>@if ($product->old_price)<s>{{ money($product->old_price) }}</s>@endif</p>
            @if ($product->summary)<p style="font-size:19px">{{ $product->summary }}</p>@endif
        </div>
        <form method="post" action="{{ route('basket.add') }}" style="display:grid;gap:20px">
            @csrf
            @if ($product->variants->count() > 1)
            <fieldset class="picks"><legend>Choose</legend>
                @foreach ($product->variants as $v)
                <label><input type="radio" name="variant" value="{{ $v->id }}" @checked($v->id === $first->id) @disabled($left[$v->id] < 1) data-price="{{ money($v->price ?? $product->price) }}" data-left="{{ $left[$v->id] }}" data-stock="{{ (int) $v->stock }}"><span>{{ $v->name }}</span></label>
                @endforeach
            </fieldset>
            @elseif ($first)<input type="hidden" name="variant" value="{{ $first->id }}">@endif
            @if ($first && $left[$first->id] > 0)
                <p class="ok" id="avail">{{ $first->stock >= 1 ? ($first->stock <= 3 ? 'Only ' . (int) $first->stock . ' left' : 'In stock') : 'Made to order for you' }}</p>
                <div class="buy"><input type="number" id="qty" name="qty" value="1" min="1" max="{{ $left[$first->id] }}" inputmode="numeric" aria-label="Quantity"><button class="btn">Add to basket</button></div>
            @else
                <button class="btn" disabled>Sold out</button>
                @if ($c->whatsappUrl())<a class="btn line" href="{{ $c->whatsappUrl("Hello, when will the {$product->name} be back? " . route('product', $product)) }}">Ask when it is back</a>@endif
            @endif
        </form>
        @if ($product->description || $product->materials_care)
        <div class="facts">
            @if ($product->description)<div><h2>About this piece</h2><p class="text">{{ $product->description }}</p></div>@endif
            @if ($product->materials_care)<div><h2>Materials and care</h2><p class="text">{{ $product->materials_care }}</p></div>@endif
        </div>
        @endif
    </div>
</div>
@if ($more->isNotEmpty())<section class="wrap" style="padding-block:24px clamp(64px,8vw,112px)"><div class="head"><h2>More from Amka</h2></div><div class="grid">@foreach ($more as $p)@include('site.card')@endforeach</div></section>@endif
@endsection
@push('scripts')
<script>
document.querySelectorAll('.thumbs button').forEach(b=>b.onclick=()=>{document.getElementById('big').src=b.dataset.src;document.querySelectorAll('.thumbs button').forEach(x=>x.setAttribute('aria-current',x===b))});
document.querySelectorAll('.picks input').forEach(r=>r.onchange=()=>{const s=+r.dataset.stock,q=document.getElementById('qty'),a=document.getElementById('avail');document.getElementById('price').textContent=r.dataset.price;if(q){q.max=r.dataset.left;if(+q.value>+q.max)q.value=q.max}if(a)a.textContent=s>3?'In stock':s>0?'Only '+s+' left':'Made to order for you'});
</script>
@endpush
