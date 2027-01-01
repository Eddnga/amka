@extends('site.layout')
@push('head')
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'Store', 'name' => $c->shop_name, 'url' => route('home'), 'logo' => $c->image('logo_full'), 'image' => $c->image('share_image'), 'telephone' => $c->phone, 'email' => $c->contact_email, 'parentOrganization' => ['@type' => 'NGO', 'name' => 'Rebirth of a Queen', 'url' => $c->main_site]] + array_filter(['sameAs' => array_values($c->socials()), 'openingHours' => $c->hoursForSchema(), 'hasMap' => $c->map_link, 'address' => $c->place() ? array_filter(['@type' => 'PostalAddress', 'streetAddress' => $c->street_address, 'addressLocality' => $c->city, 'addressCountry' => $c->country]) : null]), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endpush
@section('content')
<section class="hero"><div class="wrap">
    <div class="txt"><h1>{{ $c->hero_title }}</h1><p>{{ $c->hero_text }}</p>
        <div style="display:flex;flex-wrap:wrap;gap:10px"><a class="btn sun" href="{{ route('shop') }}">{{ $c->hero_button }}</a>@if ($c->whatsappUrl())<a class="btn white" href="{{ $c->whatsappUrl() }}">Chat on WhatsApp</a>@endif</div></div>
    @if ($heroes->count() === 3)<div class="fan">@foreach ($heroes as $p)<a href="{{ route('product', $p) }}"><img src="{{ $p->photo() }}" alt=""><span>{{ $p->name }}<b>{{ $p->priceLabel() }}</b></span></a>@endforeach</div>
    @else<img class="one" src="{{ $c->image('hero_image') }}" alt="Handmade products by {{ $c->shop_name }}">@endif
</div></section>
<div class="band" aria-hidden="true"></div>
@if ($c->pairs('promises'))<div class="wrap"><div class="promises">@foreach (array_slice($c->pairs('promises'), 0, 4) as [$t, $x])<div><b>{{ $t }}</b><span>{{ $x }}</span></div>@endforeach</div></div>@endif
@if ($categories->isNotEmpty())
<section class="wrap sec"><div class="head"><h2>Shop by category</h2><a href="{{ route('shop') }}">All products</a></div>
<div class="aisles">@foreach ($categories->sortByDesc('products_count')->take(5) as $cat)@php $pic = $cat->products->first(fn ($p) => $p->photo()); @endphp
<a class="aisle" href="{{ route('shop', ['category' => $cat->slug]) }}"><h3>{{ $cat->name }}</h3><small>{{ $cat->products_count }} {{ $cat->products_count === 1 ? 'product' : 'products' }}</small><img @if (! $pic) class="none" @endif src="{{ $pic ? $pic->photo() : asset('images/mark.png') }}" alt="" loading="lazy"> @if ($loop->first)<span class="go">Shop {{ strtolower($cat->name) }}</span>@endif</a>@endforeach</div></section>
@endif
<section class="wrap sec"><div class="head"><h2>{{ $c->featured_title }}</h2>@if ($featured->isNotEmpty())<a href="{{ route('shop') }}">See everything</a>@endif</div>
@if ($featured->isNotEmpty())<div class="grid">@foreach ($featured as $p)@include('site.card')@endforeach</div>@else<p>New pieces are on their way. Message us on WhatsApp to ask what is ready.</p>@endif</section>
@if ($offers->isNotEmpty())<section class="wrap sec"><div class="head"><h2>{{ $c->offers_title }}</h2></div><div class="grid">@foreach ($offers as $p)@include('site.card')@endforeach</div></section>@endif
<section class="wrap sec" id="custom"><div class="custom"><div><h2>{{ $c->custom_title }}</h2><p>{{ $c->custom_text }}</p></div>@if ($c->whatsappUrl())<a class="btn sun" href="{{ $c->whatsappUrl($c->custom_message) }}">{!! \App\Support\Icons::admin('whatsapp', 22) !!}Ask on WhatsApp</a>@endif</div></section>
@if ($newest->isNotEmpty())<section class="wrap sec"><div class="head"><h2>{{ $c->new_title }}</h2><a href="{{ route('shop', ['sort' => 'new']) }}">More new pieces</a></div><div class="grid">@foreach ($newest as $p)@include('site.card')@endforeach</div></section>@endif
<section class="wrap sec story" id="story"><img src="{{ $c->image('story_image') }}" alt="Trainees working at a sewing machine" loading="lazy"><div><h2>{{ $c->story_title }}</h2><p>{{ $c->story_text }}</p>@if ($c->main_site)<a class="btn ghost" href="{{ $c->main_site }}">Visit Rebirth of a Queen</a>@endif</div></section>
@if ($c->hubpage_title)<section class="wrap sec"><div class="hubcall"><div><h2>{{ $c->hubpage_title }}</h2><p>{{ $c->hubpage_text }}</p><a class="btn" href="{{ route('hub') }}">See how the hub works</a></div>@include('site.hub-prices')</div></section>@endif
@if ($stories->isNotEmpty())<section class="wrap sec"><div class="head"><h2>{{ $c->blog_title }}</h2><a href="{{ route('blog') }}">All stories</a></div><div class="stories">@foreach ($stories as $post)@include('site.post-card')@endforeach</div></section>@endif
@if ($c->pairs('faqs'))<section class="wrap sec" id="answers"><div class="head"><h2>{{ $c->faq_title }}</h2></div><div class="faq">@foreach ($c->pairs('faqs') as [$q, $a])<details @if ($loop->first) open @endif><summary>{{ $q }}</summary><p>{{ $a }}</p></details>@endforeach</div></section>@endif
<div class="last"></div>
@endsection
