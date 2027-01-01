@extends('admin.layout')
@section('title', 'Inventory')
@section('content')
@php $ico = fn ($n) => \App\Support\Icons::admin($n, 22); $url = fn ($x) => route('admin.inventory', $x); @endphp
<div class="bar"><div><h1>Inventory</h1><p class="soft">{{ $store ? 'Tools, equipment and supplies: what is here, who took what, what must come back.' : 'See what the store has and ask for what you need.' }}</p></div>
@if ($store)<div class="acts"><button class="btn alt" data-open="newitem">{!! $ico('plus') !!}New item</button><a class="btn" href="{{ route('admin.inventory.desk') }}">{!! $ico('pen') !!}Store desk</a></div>@endif</div>
@if ($store && $tab === 'items' && $q === '')
<div class="kpis">
    <a href="{{ $url([]) }}"><i>{!! $ico('briefcase') !!}</i><b>{{ money($sum['value']) }}</b><span>worth, {{ $sum['items'] }} {{ $sum['items'] === 1 ? 'item' : 'items' }}</span></a>
    <a href="{{ $url(['low' => 1]) }}"><i>{!! $ico('trend') !!}</i><b>{{ $sum['low'] }}</b><span>running low</span></a>
    <a href="{{ $url(['tab' => 'requests']) }}"><i>{!! $ico('inbox') !!}</i><b>{{ $sum['waiting'] }}</b><span>{{ $sum['waiting'] === 1 ? 'request' : 'requests' }} waiting</span></a>
    <a href="{{ $url(['tab' => 'out']) }}"><i>{!! $ico('users') !!}</i><b>{{ $sum['out'] }}</b><span>out with people{{ $sum['late'] ? ', ' : '' }}@if ($sum['late'])<strong class="red">{{ $sum['late'] }} late</strong>@endif</span></a>
</div>
@endif
<nav class="tabs" aria-label="Inventory">@foreach ($tabs as $k => $l)<a href="{{ $url($k === 'items' ? [] : ['tab' => $k]) }}" @if ($tab === $k) aria-current="page" @endif>{{ $l }}</a>@endforeach</nav>

@if ($tab === 'items')
<form class="find" role="search"><input type="search" name="q" value="{{ $q }}" placeholder="Find an item or code" aria-label="Find an item"><select name="category" aria-label="Category" onchange="this.form.submit()"><option value="">All categories</option>@foreach ($categories as $k)<option @selected(request('category') === $k)>{{ $k }}</option>@endforeach</select><button class="btn alt">Search</button>@if ($q !== '' || request('category') || request('low'))<a href="{{ $url([]) }}">Show all</a>@endif</form>
@if ($items->isEmpty())<section class="card"><h2>{{ $sum['items'] ? 'Nothing matches' : 'The store has no items yet' }}</h2><p class="soft">{{ $sum['items'] ? 'Try another name or category.' : ($store ? 'Add sewing machines, scissors, needles, packaging, anything people take from the store.' : 'The storekeeper has not added any yet.') }}</p></section>@else
<section class="card flush"><div class="scroll"><table class="phone"><thead><tr><th>Item</th><th class="r">In the store</th><th class="wideonly">Category</th><th class="wideonly">Kept</th><th></th></tr></thead><tbody>
@foreach ($items as $i)<tr @if (! $i->active) style="opacity:.6" @endif><td>@if ($store)<a href="{{ route('admin.inventory.item', $i) }}"><b>{{ $i->name }}</b></a>@else<b>{{ $i->name }}</b>@endif<br><span class="soft">{{ collect([$i->code, $i->returnable ? 'Must come back' : null, $i->active ? null : 'No longer stocked'])->filter()->implode(', ') }}</span></td>
<td class="r"><b class="{{ $i->quantity <= 0 ? 'red' : ($i->isLow() ? 'amber' : '') }}">{{ $i->amount() }}</b>@if ($i->quantity <= 0)<br><span class="red">None left</span>@elseif ($i->isLow())<br><span class="amber">Running low</span>@endif</td>
<td class="wideonly">{{ $i->category }}</td><td class="wideonly soft">{{ $i->location }}</td>
<td class="r">@if ($i->active)<div class="acts">@if ($store)<a class="btn alt" href="{{ route('admin.inventory.desk', ['item' => $i->id]) }}">Give out</a><button class="btn alt" data-open="getin" data-action="{{ route('admin.inventory.receive', $i) }}" data-fill="{{ json_encode(['what' => $i->name . ', ' . $i->amount() . ' now']) }}">Receive</button>@else<button class="btn alt" data-open="ask" data-action="{{ route('admin.inventory.ask', $i) }}" data-fill="{{ json_encode(['what' => $i->name . ', ' . $i->amount() . ' in the store']) }}">Ask for it</button>@endif</div>@endif</td></tr>@endforeach
</tbody></table></div></section>@endif
@endif

@if ($tab === 'requests')
<section class="card flush"><div class="scroll"><table class="phone"><tbody>
@forelse ($requests as $r)<tr><td><b>{{ $r->item->amount($r->quantity) }} {{ $r->item->name }}</b><br><span class="soft">{{ $r->user->name }}, {{ $r->created_at->format('j M, H:i') }}{{ $r->needed_by ? ', needed by ' . $r->needed_by->format('j M') : '' }}</span>@if ($r->reason)<br>{{ $r->reason }}@endif @if ($r->reply)<br><span class="soft">Store: {{ $r->reply }}</span>@endif</td>
<td class="r"><span class="tag {{ ['waiting' => 'new', 'issued' => 'ok', 'declined' => 'bad'][$r->status] ?? '' }}">{{ $r::STATUS[$r->status] }}</span>@if ($r->status === 'waiting')<br><span class="{{ $r->item->quantity < $r->quantity ? 'red' : 'soft' }}">{{ $r->item->amount() }} here</span>@endif</td>
<td class="r">@if ($r->status === 'waiting')<div class="acts">@if ($store)<button class="btn" @disabled($r->item->quantity < $r->quantity) data-open="give" data-action="{{ route('admin.inventory.give', $r) }}" data-fill="{{ json_encode(['what' => $r->item->amount($r->quantity) . ' ' . $r->item->name . ' for ' . $r->user->name]) }}">Give</button><button class="btn alt" data-open="no" data-action="{{ route('admin.inventory.decline', $r) }}" data-fill="{{ json_encode(['what' => $r->item->name . ' for ' . $r->user->name]) }}">Decline</button>@endif @if ($r->user_id === auth()->id())<form method="post" action="{{ route('admin.inventory.cancel', $r) }}">@csrf<button class="btn alt">Cancel</button></form>@endif</div>@endif</td></tr>
@empty<tr><td class="soft">{{ $store ? 'Nobody has asked for anything.' : 'You have not asked for anything yet. Find the item and press Ask for it.' }}</td></tr>@endforelse
</tbody></table></div></section>@include('admin.pager', ['p' => $requests])
@endif
@if ($tab === 'out' || $tab === 'mine')<section class="card flush">@include('admin.inventory-out', ['who' => $tab === 'out'])</section>@endif
@if ($tab === 'history')<section class="card flush">@include('admin.inventory-moves')</section>@include('admin.pager', ['p' => $history])@endif

@if ($store)
<x-modal id="newitem" title="New item"><form method="post" action="{{ route('admin.inventory.store') }}">@csrf @include('admin.inventory-fields')<button class="btn">Add item</button></form></x-modal>
<x-modal id="getin" title="Receive stock"><form method="post">@csrf<p data-text="what"></p><div class="g2"><label class="f">How many came in<input type="number" step="any" min="0.01" name="qty" required></label><label class="f">Delivery note or invoice<input name="reference" maxlength="120"></label></div><button class="btn">Add to the store</button></form></x-modal>
<x-modal id="give" title="Give it out"><form method="post">@csrf<p data-text="what"></p><label class="f">Due back<small>Only if it must come back</small><input type="date" name="due" min="{{ today()->toDateString() }}"></label><label class="f">Message to them<input name="reply" maxlength="300"></label><button class="btn">Give</button></form></x-modal>
<x-modal id="no" title="Decline this request"><form method="post">@csrf<p data-text="what"></p><label class="f">Why<input name="reply" required maxlength="300"></label><button class="btn red">Decline</button></form></x-modal>
@else
<x-modal id="ask" title="Ask the store"><form method="post">@csrf<p data-text="what"></p><div class="g2"><label class="f">How many<input type="number" step="any" min="0.01" name="qty" value="1" required></label><label class="f">Needed by<input type="date" name="needed_by" min="{{ today()->toDateString() }}"></label></div><label class="f">What for<input name="reason" maxlength="300"></label><button class="btn">Ask for it</button></form></x-modal>
@endif
@endsection
