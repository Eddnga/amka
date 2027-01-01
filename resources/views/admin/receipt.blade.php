<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Receipt {{ $order->number }}</title>
<style>@page{size:80mm auto;margin:3mm}body{font:13px/1.45 Arial,sans-serif;color:#000;width:72mm;margin:12px auto}img{width:26mm;display:block;margin:0 auto 6px;filter:grayscale(1) contrast(3)}p{margin:0}.c{text-align:center}.l{display:flex;justify-content:space-between;gap:8px;padding:2px 0}hr{border:0;border-top:1px dashed #000;margin:7px 0}.t{font-size:17px;font-weight:bold}button{font:16px Arial;padding:12px 20px;width:100%;margin-bottom:14px}@media print{button{display:none}body{margin:0}}</style></head>
<body><button onclick="print()">Print</button>
<img src="{{ asset('images/logo.png') }}" alt="{{ $c->shop_name }}">
<p class="c">{{ $c->phone }}<br>{{ request()->getHost() }}</p><hr>
<p>Receipt: {{ $order->number }}<br>{{ $order->created_at->format('j M Y H:i') }}@if ($order->user)<br>Served by: {{ \Illuminate\Support\Str::before($order->user->name, ' ') }}@endif @if ($order->customer)<br>Customer: {{ $order->customer }}@endif</p>
@if ($order->status === 'cancelled')<p class="c t">CANCELLED</p>@endif<hr>
@foreach ($order->items as $i)<p>{{ $i->name }}</p><p class="l"><span>{{ $i->qty }} x {{ number_format($i->price) }}</span><span>{{ number_format($i->qty * $i->price) }}</span></p>@endforeach<hr>
@if ($order->discount > 0)<p class="l"><span>Discount</span><span>-{{ number_format($order->discount) }}</span></p>@endif
@if ($order->delivery_fee > 0)<p class="l"><span>Delivery</span><span>{{ number_format($order->delivery_fee) }}</span></p>@endif
<p class="l t"><span>Total</span><span>{{ money($order->total) }}</span></p>
@foreach ($order->payments as $p)<p class="l"><span>{{ \App\Models\Payment::METHODS[$p->method] }} {{ $p->reference }}</span><span>{{ number_format($p->amount) }}</span></p>@endforeach
@if ($order->cash_received)<p class="l"><span>Cash given</span><span>{{ number_format($order->cash_received) }}</span></p><p class="l"><span>Change</span><span>{{ number_format($order->cash_received - $order->total) }}</span></p>@endif
@if ($order->balance() > 0 && $order->status !== 'cancelled')<p class="l"><b>Balance</b><b>{{ money($order->balance()) }}</b></p>@endif
<hr><p class="c">{{ $c->receipt_footer }}</p>@if (request('print'))<script>addEventListener('load',()=>print())</script>@endif</body></html>
