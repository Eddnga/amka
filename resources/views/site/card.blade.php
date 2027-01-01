<article class="card">
    <div class="ph">
        @if ($p->photo())<img src="{{ $p->photo() }}" alt="{{ $p->name }}" loading="lazy">@else<img class="none" src="{{ asset('images/mark.png') }}" alt="">@endif
        @if (! $p->buyable())<span class="flag">Sold out</span>@elseif ($p->stock() < 1)<span class="flag">Made to order</span>@endif
    </div>
    <h3><a href="{{ route('product', $p) }}">{{ $p->name }}</a></h3>
    <p class="price">{{ $p->priceLabel() }}@if ($p->old_price)<s><span class="skip">was</span> {{ money($p->old_price) }}</s>@endif</p>
</article>
