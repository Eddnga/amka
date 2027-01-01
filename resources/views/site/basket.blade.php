@extends('site.layout')
@section('title', 'Your basket | ' . $c->shop_name)
@push('head')<meta name="robots" content="noindex">@endpush
@section('content')
<div class="wrap" style="padding-block:40px clamp(64px,8vw,112px)">
<h1 style="font-size:clamp(38px,5vw,68px);margin-bottom:28px">Your basket</h1>
@if (! $lines)
    <div class="empty" style="padding-top:12px"><p>There is nothing in it yet.</p><a class="btn" href="{{ route('shop') }}">Shop the collection</a></div>
@else
<div class="basket">
    <section aria-label="Items">
        @foreach ($lines as [$v, $n])
        <div class="item">
            <div class="ph">@if ($v->product->photo())<img src="{{ $v->product->photo() }}" alt="">@else<img class="none" src="{{ asset('images/mark.png') }}" alt="">@endif</div>
            <div><h3><a href="{{ route('product', $v->product) }}" style="color:inherit;text-decoration:none">{{ $v->label() }}</a></h3>
                <form class="qty" method="post" action="{{ route('basket.update') }}">@csrf<input type="hidden" name="variant" value="{{ $v->id }}">
                    <input type="number" name="qty" value="{{ $n }}" min="0" max="{{ \App\Support\Cart::limit($v) }}" aria-label="Quantity of {{ $v->label() }}" onchange="this.form.submit()"><noscript><button class="link">Update</button></noscript>
                    <button class="link" onclick="this.form.qty.value=0">Remove</button></form></div>
            <b>{{ money($v->amount() * $n) }}</b>
        </div>
        @endforeach
        <p class="sum"><span>Total</span><span>{{ money($total) }}</span></p>
        <p class="help" style="margin-top:8px">{{ $c->pickup_text }}</p>
    </section>
    <form class="form" method="post" action="{{ route('order.place') }}">
        @csrf
        <h2>Send your order</h2>
        @if ($errors->any())<p class="err" role="alert">Please check: {{ $errors->first() }}</p>@endif
        <label class="field">Name<input name="customer" value="{{ old('customer') }}" required maxlength="120" autocomplete="name"></label>
        <label class="field">Phone or WhatsApp number<input type="tel" name="phone" value="{{ old('phone') }}" required maxlength="40" autocomplete="tel"></label>
        <label class="field">Email<small>Needed if you order by email. We send you a copy.</small><input type="email" name="email" id="email" value="{{ old('email') }}" maxlength="160" autocomplete="email"></label>
        <fieldset class="picks"><legend>How will you get it?</legend>
            <label><input type="radio" name="delivery" value="pickup" @checked(old('delivery', 'pickup') === 'pickup')><span>I will pick it up</span></label>
            <label><input type="radio" name="delivery" value="delivery" @checked(old('delivery') === 'delivery')><span>Deliver it</span></label>
        </fieldset>
        <label class="field" id="addr">Delivery address<input name="address" value="{{ old('address') }}" maxlength="300" autocomplete="street-address" placeholder="Town, estate or street, building"></label>
        <label class="field">Anything we should know?<textarea name="note" maxlength="1000" placeholder="Colour, size, date you need it">{{ old('note') }}</textarea></label>
        <label class="hp" aria-hidden="true">Website<input name="website" tabindex="-1" autocomplete="off"></label>
        @if ($c->whatsappUrl())<button class="btn" name="via" value="whatsapp">Order on WhatsApp</button>@endif
        <button class="btn line" name="via" value="email">Order by email</button>
    </form>
</div>
@endif
</div>
@endsection
@push('scripts')
<script>
(()=>{const a=document.getElementById('addr');if(!a)return;const f=()=>{const d=document.querySelector('[name=delivery]:checked').value==='delivery';a.hidden=!d;a.style.display=d?'':'none';a.querySelector('input').required=d};document.querySelectorAll('[name=delivery]').forEach(r=>r.onchange=f);f();
document.querySelectorAll('[name=via]').forEach(b=>b.addEventListener('click',()=>{document.getElementById('email').required=b.value==='email'}))})();
</script>
@endpush
