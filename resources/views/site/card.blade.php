@php $one = $p->variants->count() === 1 ? $p->variants->first() : null; $can = $p->buyable(); @endphp
<article class="card">
    <div class="ph">
        @if ($p->photo())<img src="{{ $p->photo() }}" alt="{{ $p->name }}" loading="lazy">@else<img class="none" src="{{ asset('images/mark.png') }}" alt="">@endif
        @if ($p->old_price > $p->price)<span class="off">-{{ round(($p->old_price - $p->price) / $p->old_price * 100) }}%</span>@endif
        @if (! $can)<span class="flag">Sold out</span>@elseif ($p->stock() < 1)<span class="flag">Made to order</span>@endif
    </div>
    <button type="button" class="heart" data-id="{{ $p->id }}" aria-pressed="false" aria-label="Save {{ $p->name }}">{!! \App\Support\Icons::admin('heart', 22) !!}</button>
    <div class="body">
        <h3><a href="{{ route('product', $p) }}">{{ $p->name }}</a></h3>
        <p class="price">{{ $p->priceLabel() }}@if ($p->old_price > $p->price)<s><span class="sr">was</span> {{ money($p->old_price) }}</s>@endif</p>
        <div class="do">
            @if (! $can)<a class="btn ghost" href="{{ route('product', $p) }}">See details</a>
            @elseif ($one)<form method="post" action="{{ route('basket.add') }}" data-add>@csrf<input type="hidden" name="variant" value="{{ $one->id }}"><input type="hidden" name="qty" value="1"><button class="btn">{!! \App\Support\Icons::admin('bag', 20) !!}Add to basket</button></form>
            @else<a class="btn" href="{{ route('product', $p) }}">Choose options</a>@endif
            @if ($c->whatsappUrl())<a class="btn wa" href="{{ $c->whatsappUrl(($can ? 'Hello, I would like to order: ' : 'Hello, when will this be back? ') . $p->name . ' (' . $p->priceLabel() . ') ' . route('product', $p)) }}">{!! \App\Support\Icons::admin('whatsapp', 20) !!}<span>WhatsApp</span></a>@endif
        </div>
    </div>
</article>
