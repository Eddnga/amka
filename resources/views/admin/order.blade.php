@extends('admin.layout')
@section('title', $order->number)
@section('content')
@php $admin = auth()->user()->can_do('admin'); $makes = auth()->user()->can_do('production'); @endphp
<div class="bar"><div><h1>{{ $order->number }} <span class="tag {{ $order->status }}" style="vertical-align:middle">{{ $order::STATUS[$order->status] }}</span></h1>
<p class="soft">{{ $order->channel === 'pos' ? 'Sold at the POS by ' . ($order->user?->name ?? 'someone who left') : 'Online order by ' . ($order->via === 'whatsapp' ? 'WhatsApp' : 'email') }}, {{ $order->created_at->format('j M Y, H:i') }}</p></div>
<div class="acts">
    @php $next = ['new' => ['confirmed', 'Confirm order'], 'confirmed' => ['ready', 'Mark ready'], 'ready' => ['done', 'Mark completed']][$order->status] ?? null; @endphp
    @if ($whatsapp)<a class="btn alt" href="{{ $whatsapp }}" target="_blank" rel="noopener">Reply on WhatsApp</a>@endif
    <a class="btn alt" href="{{ route('admin.orders.receipt', $order) }}" target="_blank">Receipt</a>
    @if ($next)<form method="post" action="{{ route('admin.orders.status', $order) }}">@csrf<input type="hidden" name="status" value="{{ $next[0] }}"><button class="btn">{{ $next[1] }}</button></form>@endif
</div></div>
@if ($missing && in_array($order->status, ['new', 'confirmed']))
<div class="card" style="border-color:#e5c07a"><h2>Some pieces still have to be made</h2>
@foreach ($missing as [$v, $n])<div class="bar"><span><b>{{ $n }} × {{ $v->label() }}</b></span>@if ($makes)<a class="btn alt" href="{{ route('admin.batches', ['variant' => $v->id, 'qty' => $n, 'order' => $order->id]) }}">Plan a batch of {{ $n }}</a>@endif</div>@endforeach</div>
@endif
<div class="wide">
<div class="stack">
<section class="card flush"><div class="scroll"><table><thead><tr><th>Item</th><th class="r">Price</th><th class="r">Qty</th><th class="r">Amount</th></tr></thead><tbody>
@foreach ($order->items as $i)<tr><td>{{ $i->name }}<br><span class="soft">{{ $i->variant->sku }}</span></td><td class="r">{{ money($i->price) }}</td><td class="r">{{ $i->qty }}</td><td class="r">{{ money($i->price * $i->qty) }}</td></tr>@endforeach</tbody></table></div>
<div class="kv" style="padding:4px 20px 20px">
<div><span>Subtotal</span><span>{{ money($order->subtotal) }}</span></div>
@if ($order->discount > 0)<div><span>Discount</span><span>-{{ money($order->discount) }}</span></div>@endif
@if ($order->delivery_fee > 0)<div><span>Delivery</span><span>{{ money($order->delivery_fee) }}</span></div>@endif
<div class="t"><span>Total</span><span>{{ money($order->total) }}</span></div>
@if ($order->status !== 'cancelled')<div><span>Paid</span><span>{{ money($order->paid) }}</span></div>@if ($order->balance() > 0)<div class="red"><b>Balance</b><b>{{ money($order->balance()) }}</b></div>@endif @endif
</div></section>
<section class="card"><div class="bar"><h2>Payments</h2>@if ($order->balance() > 0 && $order->status !== 'cancelled')<button class="btn alt" data-open="pay">Record a payment</button>@endif</div>
@forelse ($order->payments as $p)<div class="bar"><span>{{ \App\Models\Payment::METHODS[$p->method] }} {{ $p->reference }}<br><span class="soft">{{ $p->created_at->format('j M, H:i') }}</span></span><b>{{ money($p->amount) }}</b></div>@empty<p class="soft">No payment yet.</p>@endforelse</section>
</div>
<div class="stack">
<section class="card"><h2>Customer</h2><p>{{ $order->customer ?: 'Walk-in customer' }}@if ($order->phone)<br><a href="tel:{{ preg_replace('/[^\d+]/', '', $order->phone) }}">{{ $order->phone }}</a>@endif @if ($order->email)<br><a href="mailto:{{ $order->email }}">{{ $order->email }}</a>@endif</p>
@if ($order->channel === 'online')<p>{{ $order->delivery === 'delivery' ? 'Deliver to: ' . $order->address : 'Will pick it up' }}</p>@endif
@if ($order->note)<p><b>Their note:</b> {{ $order->note }}</p>@endif</section>
<section class="card"><h2>Delivery, discount and notes</h2><form method="post" action="{{ route('admin.orders.details', $order) }}" style="display:grid;gap:12px">@csrf
<div class="g2"><label class="f">Delivery cost<input type="number" step="any" min="0" name="delivery_fee" value="{{ $order->delivery_fee }}" @readonly(! $order->isOpen())></label><label class="f">Discount<input type="number" step="any" min="0" name="discount" value="{{ $order->discount }}" @readonly(! $order->isOpen())></label></div>
@if ($order->delivery === 'delivery')<label class="f">Deliver to<input name="address" value="{{ $order->address }}"></label>@endif
<label class="f">Staff note<small>Customers don't see this</small><textarea name="staff_note">{{ $order->staff_note }}</textarea></label><button class="btn alt">Save</button></form></section>
@php $from = $order->movements->where('reason', 'sold'); @endphp
@if ($from->isNotEmpty() && $order->status !== 'cancelled')<section class="card"><h2>Where the pieces came from</h2>@foreach ($from as $m)<p>{{ qty(-$m->qty) }} × {{ $m->item->label() }}: @if ($m->lot->batch)@if ($makes)<a href="{{ route('admin.trace', ['q' => $m->lot->batch->code]) }}">batch {{ $m->lot->batch->code }}</a>@else batch {{ $m->lot->batch->code }}@endif @else counted in stock @endif</p>@endforeach</section>@endif
@if ($order->batches->isNotEmpty())<section class="card"><h2>Batches for this order</h2>@foreach ($order->batches as $b)<p>{{ $b->code }}: {{ $b->planned }} pcs, {{ strtolower($b->stage ?? $b::STATUS[$b->status]) }}</p>@endforeach</section>@endif
@if ($admin && $order->status !== 'cancelled')<button class="btn red" data-open="cancel">Cancel this order</button>@endif
</div></div>
<x-modal id="pay" title="Record a payment"><form method="post" action="{{ route('admin.orders.pay', $order) }}">@csrf
<div class="g2"><label class="f">How<select name="method">@foreach (\App\Models\Payment::METHODS as $k => $l)<option value="{{ $k }}" @selected($k === 'mpesa')>{{ $l }}</option>@endforeach</select></label><label class="f">Amount<input type="number" step="any" min="1" max="{{ $order->balance() }}" name="amount" value="{{ max(0, $order->balance()) }}" required></label></div>
<label class="f">M-Pesa code or reference<input name="reference" maxlength="60" autocapitalize="characters"></label><button class="btn">Save payment</button></form></x-modal>
<x-modal id="cancel" title="Cancel {{ $order->number }}?"><form method="post" action="{{ route('admin.orders.cancel', $order) }}">@csrf
<p>The pieces go back to stock.@if ($order->paid > 0) The {{ money($order->paid) }} already paid is recorded as given back, so return it to the customer.@endif</p>
<label class="f">Why?<input name="why" maxlength="300"></label><button class="btn red">Cancel the order</button></form></x-modal>
@endsection
