<!doctype html><html lang="en"><body style="margin:0;background:#f4eff7;font-family:Arial,sans-serif;color:#2a143a;font-size:16px;line-height:1.5">
<div style="max-width:560px;margin:0 auto;padding:24px 16px">
<div style="background:#8042a3;color:#8fe3d7;padding:22px 24px;font-family:Georgia,serif;font-size:24px">{{ $c->shop_name }}</div>
<div style="background:#fff;padding:24px">
@if ($forShop)
    <p style="margin:0 0 16px"><b>New order {{ $order->number }}</b>, sent {{ $order->via === 'whatsapp' ? 'through WhatsApp' : 'by email' }}.</p>
    <p style="margin:0 0 16px">{{ $order->customer }}<br>{{ $order->phone }}@if ($order->email)<br>{{ $order->email }}@endif<br>{{ $order->delivery === 'delivery' ? 'Deliver to: ' . $order->address : 'Will pick it up' }}@if ($order->note)<br>Note: {{ $order->note }}@endif</p>
@else
    <p style="margin:0 0 16px">Hello {{ $order->customer }},</p><p style="margin:0 0 16px">{{ $c->thanks_text }}</p>
@endif
<table style="width:100%;border-collapse:collapse">
@foreach ($order->items as $i)<tr><td style="padding:9px 0;border-bottom:1px solid #e3dbe8">{{ $i->qty }} × {{ $i->name }}</td><td style="padding:9px 0;border-bottom:1px solid #e3dbe8;text-align:right;white-space:nowrap">{{ money($i->qty * $i->price) }}</td></tr>@endforeach
<tr><td style="padding:12px 0"><b>Total{{ $order->delivery === 'delivery' ? ' (plus delivery)' : '' }}</b></td><td style="padding:12px 0;text-align:right"><b>{{ money($order->total) }}</b></td></tr>
</table>
@if ($forShop)
    <p style="margin:16px 0 0"><a href="{{ route('admin.orders.show', $order) }}" style="display:inline-block;background:#8042a3;color:#fff;padding:13px 22px;text-decoration:none">Open the order</a></p>
@else
    <p style="margin:16px 0">{{ $c->pay_text }}</p>
    <p style="margin:0"><a href="{{ route('order.thanks', $order) }}" style="color:#8042a3">See your order</a></p>
@endif
</div></div></body></html>
