@extends('admin.layout')
@section('title', $item->name)
@section('content')
<div class="bar"><div><p><a href="{{ route('admin.inventory') }}">Inventory</a></p><h1>{{ $item->name }}</h1><p class="{{ $item->isLow() ? 'amber' : 'soft' }}">{{ $item->amount() }} in the store{{ $item->isLow() ? ', running low' : '' }}{{ $item->location ? ', ' . $item->location : '' }}</p></div>
<div class="acts"><button class="btn alt" data-open="edit">Edit</button><button class="btn alt" data-open="count">Correct the count</button><a class="btn alt" data-pop href="{{ route('admin.deliveries.create', ['item' => $item->id]) }}">Receive</a>@if ($item->active)<a class="btn" data-pop href="{{ route('admin.inventory.desk', ['item' => $item->id]) }}">Give out</a>@endif</div></div>
<div class="cols">
<section class="card flush"><div class="bar"><h2>In and out</h2></div>@include('admin.inventory-moves', ['withItem' => false])</section>
<div class="stack">@if ($item->returnable)<section class="card flush"><div class="bar"><h2>Out with people</h2></div>@include('admin.inventory-out', ['who' => true])</section>@endif
<section class="card"><h2>Details</h2><div class="kv">@foreach (['Code' => $item->code, 'Category' => $item->category, 'Comes back' => $item->returnable ? 'Yes, after use' : 'No, it is used up', 'Warn at' => $item->low_level > 0 ? $item->amount($item->low_level) : 'Never', 'Cost of one' => $item->unit_cost !== null ? money($item->unit_cost) : null, 'Notes' => $item->notes] as $k => $v)@if ($v !== null)<div><span class="soft">{{ $k }}</span><span>{{ $v }}</span></div>@endif @endforeach</div></section></div></div>
@include('admin.pager', ['p' => $history])
<x-modal id="edit" title="Edit item"><form method="post" action="{{ route('admin.inventory.update', $item) }}">@csrf @method('PUT') @include('admin.inventory-fields')<label class="check"><input type="checkbox" name="active" value="1" @checked($item->active)>We still stock this</label><button class="btn">Save</button></form></x-modal>
<x-modal id="count" title="Correct the count"><form method="post" action="{{ route('admin.inventory.count', $item) }}">@csrf<p>The system says {{ $item->amount() }}.</p><div class="g2"><label class="f">You counted<input type="number" step="any" min="0" name="counted" required></label><label class="f">Why is it different<input name="why" required maxlength="300" placeholder="Damaged, lost"></label></div><button class="btn">Save the count</button></form></x-modal>
@endsection
