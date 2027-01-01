@extends('site.layout')
@section('title', 'Order ' . $order->number . ' | ' . $c->shop_name)
@push('head')<meta name="robots" content="noindex">@endpush
@section('content')
<div class="wrap"><div class="sec last thanks">
    @if ($order->via === 'whatsapp' && $order->status === 'new')
        <h1>One last step: send it</h1>
        <p style="font-size:19px">Your order {{ $order->number }} is saved. Send the message in WhatsApp so we can confirm it with you.</p>
        <a class="btn wa" id="wa" href="{{ $whatsapp }}">Open WhatsApp and send</a>
    @elseif ($order->status === 'cancelled')
        <h1>This order was cancelled</h1>
    @else
        <h1>Thank you, {{ \Illuminate\Support\Str::before($order->customer, ' ') }}</h1>
        <p style="font-size:19px">{{ $c->thanks_text }}</p>
        @if ($whatsapp && $order->status === 'new')<a class="btn ghost" href="{{ $whatsapp }}">Also send it on WhatsApp</a>@endif
    @endif
    <div class="box">
        <p class="row"><b>Order {{ $order->number }}</b><span>{{ ['new' => 'Waiting for us to confirm', 'confirmed' => 'Confirmed', 'ready' => 'Ready', 'done' => 'Completed', 'cancelled' => 'Cancelled'][$order->status] }}</span></p>
        @foreach ($order->items as $i)<p class="row"><span>{{ $i->qty }} × {{ $i->name }}</span><span>{{ money($i->qty * $i->price) }}</span></p>@endforeach
        @if ($order->discount > 0)<p class="row"><span>Discount</span><span>-{{ money($order->discount) }}</span></p>@endif
        @if ($order->delivery === 'delivery')<p class="row"><span>Delivery</span><span>{{ $order->delivery_fee > 0 ? money($order->delivery_fee) : 'We will confirm the cost' }}</span></p>@endif
        <p class="sum"><span>Total</span><span>{{ money($order->total) }}</span></p>
    </div>
    @if (in_array($order->status, ['new', 'confirmed']))<p class="text">{{ $c->pay_text }}</p>@endif
    <a href="{{ route('shop') }}">Back to the shop</a>
</div></div>
@endsection
@if (session('fresh') && $order->via === 'whatsapp' && $whatsapp)
@push('scripts')<script>setTimeout(()=>{location.href=document.getElementById('wa').href},900)</script>@endpush
@endif
