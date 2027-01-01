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
@unless ($product->published)<div class="note bad"><div class="wrap">Only staff can see this page. The product is hidden from the shop.</div></div>@endunless
<nav class="wrap crumb" aria-label="You are here"><a href="{{ route('shop') }}">All products</a>@if ($product->category) / <a href="{{ route('shop', ['category' => $product->category->slug]) }}">{{ $product->category->name }}</a>@endif</nav>
<div class="wrap prod">
    <div class="gal">
        <div class="ph">@if ($photos)<img id="big" src="{{ $photos[0] }}" alt="{{ $product->name }}">@else<img class="none" src="{{ asset('images/mark.png') }}" alt="">@endif @if ($product->old_price > $product->price)<span class="off">-{{ round(($product->old_price - $product->price) / $product->old_price * 100) }}%</span>@endif<button type="button" class="heart" data-id="{{ $product->id }}" aria-pressed="false" aria-label="Save for later">{!! \App\Support\Icons::admin('heart', 22) !!}</button></div>
        @if (count($photos) > 1)<div class="thumbs">@foreach ($photos as $i => $src)<button type="button" data-src="{{ $src }}" aria-label="Photo {{ $i + 1 }}" aria-current="{{ $i ? 'false' : 'true' }}"><img src="{{ $src }}" alt=""></button>@endforeach</div>@endif
    </div>
    <div class="info">
        <h1>{{ $product->name }}</h1>
        <p class="price"><span id="price">{{ money($first?->price ?? $product->price) }}</span>@if ($product->old_price > $product->price)<s>{{ money($product->old_price) }}</s>@endif</p>
        @if ($product->summary)<p class="lead">{{ $product->summary }}</p>@endif
        <form method="post" action="{{ route('basket.add') }}" data-add style="display:grid;gap:18px">@csrf
            @if ($product->variants->count() > 1)
            <fieldset class="picks"><legend>Choose</legend>@foreach ($product->variants as $v)<label><input type="radio" name="variant" value="{{ $v->id }}" @checked($v->id === $first->id) @disabled($left[$v->id] < 1) data-price="{{ money($v->price ?? $product->price) }}" data-left="{{ $left[$v->id] }}" data-stock="{{ (int) $v->stock }}"><span>{{ $v->name }}</span></label>@endforeach</fieldset>
            @elseif ($first)<input type="hidden" name="variant" value="{{ $first->id }}">@endif
            @php $can = $first && $left[$first->id] > 0; $wa = $c->whatsappUrl(($can ? 'Hello, I would like to order: ' : 'Hello, when will this be back? ') . $product->name . ' ' . route('product', $product)); @endphp
            @if ($can)<p class="ok" id="avail">{{ $first->stock >= 1 ? ($first->stock <= 3 ? 'Only ' . (int) $first->stock . ' left' : 'In stock') : 'Made to order for you' }}</p>@endif
            <div class="buy">@if ($can)<input class="num" type="number" id="qty" name="qty" value="1" min="1" max="{{ $left[$first->id] }}" inputmode="numeric" aria-label="Quantity"><button class="btn">{!! \App\Support\Icons::admin('bag', 20) !!}Add to basket</button>@else<button class="btn" disabled style="grid-column:1/-1">Sold out</button>@endif
            @if ($wa)<a class="btn wa" href="{{ $wa }}">{!! \App\Support\Icons::admin('whatsapp', 20) !!}{{ $can ? 'Ask about it on WhatsApp' : 'Ask when it is back' }}</a>@endif</div>
        </form>
        @if ($product->description || $product->materials_care)<div class="facts">@if ($product->description)<div><h2>About this piece</h2><p class="text">{{ $product->description }}</p></div>@endif @if ($product->materials_care)<div><h2>Materials and care</h2><p class="text">{{ $product->materials_care }}</p></div>@endif</div>@endif
    </div>
</div>
@if ($more->isNotEmpty())<section class="wrap sec"><div class="head"><h2>You may also like</h2></div><div class="grid">@foreach ($more as $p)@include('site.card')@endforeach</div></section>@endif
<div class="last"></div>
@endsection
@push('scripts')
<script>
document.querySelectorAll('.thumbs button').forEach(b=>b.onclick=()=>{document.getElementById('big').src=b.dataset.src;document.querySelectorAll('.thumbs button').forEach(x=>x.setAttribute('aria-current',x===b))});
document.querySelectorAll('.picks input').forEach(r=>r.onchange=()=>{const s=+r.dataset.stock,q=document.getElementById('qty'),a=document.getElementById('avail');document.getElementById('price').textContent=r.dataset.price;if(q){q.max=r.dataset.left;if(+q.value>+q.max)q.value=q.max}if(a)a.textContent=s>3?'In stock':s>0?'Only '+s+' left':'Made to order for you'});
</script>
@endpush
