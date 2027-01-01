@extends('admin.layout')
@section('title', 'Orders')
@section('content')
<div class="bar"><h1>Orders</h1><form class="acts" method="get"><input type="search" name="q" value="{{ $q }}" placeholder="Number, name or phone" aria-label="Search orders" style="width:250px"><button class="btn alt">Search</button></form></div>
<nav class="tabs" aria-label="Filter">@foreach (['open' => 'Open', 'new' => 'New', 'confirmed' => 'Confirmed', 'ready' => 'Ready', 'done' => 'Completed', 'cancelled' => 'Cancelled', 'pos' => 'POS sales', 'all' => 'All'] as $k => $l)<a href="{{ route('admin.orders', ['tab' => $k]) }}" @if ($tab === $k) aria-current="page" @endif>{{ $l }}@if (in_array($k, ['new', 'confirmed', 'ready']) && ($counts[$k] ?? 0)) ({{ $counts[$k] }})@endif</a>@endforeach</nav>
<section class="card flush"><div class="scroll"><table>
<thead><tr><th>Order</th><th>Customer</th><th>From</th><th>Status</th><th>Payment</th><th class="r">Total</th></tr></thead><tbody>
@forelse ($orders as $o)<tr><td><a href="{{ route('admin.orders.show', $o) }}"><b>{{ $o->number }}</b></a><br><span class="soft">{{ $o->created_at->format('j M, H:i') }}</span></td><td>{{ $o->customer ?: 'Walk-in' }}<br><span class="soft">{{ $o->phone }}</span></td><td>{{ $o->channel === 'pos' ? 'POS' : ($o->via === 'whatsapp' ? 'WhatsApp' : 'Email') }}</td><td><span class="tag {{ $o->status }}">{{ $o::STATUS[$o->status] }}</span></td><td>@if ($o->status !== 'cancelled')<span class="tag {{ $o->balance() <= 0 ? 'ok' : 'warn' }}">{{ $o->payLabel() }}</span>@endif</td><td class="r"><b>{{ money($o->total) }}</b></td></tr>
@empty<tr><td colspan="6" class="soft">No orders here.</td></tr>@endforelse
</tbody></table></div></section>
@include('admin.pager', ['p' => $orders])
@endsection
