@extends('admin.layout')
@section('title', $product->name)
@section('content')
@php $full = auth()->user()->can_do('production'); @endphp
<div class="bar"><h1>{{ $product->name }}</h1>@if ($product->exists)<div class="acts"><a class="btn alt" href="{{ route('product', $product) }}" target="_blank">See it in the shop</a>@if ($full)<a class="btn alt" href="{{ route('admin.batches', ['variant' => $product->variants->first()?->id, 'qty' => 1]) }}">Make more</a>@endif</div>@endif</div>
@include('admin.product-fields')
@if ($full && $product->exists)<form id="df" method="post" action="{{ route('admin.products.destroy', $product) }}" data-confirm="Remove {{ $product->name }} from the shop and the POS? Old orders keep it.">@csrf @method('DELETE')</form>
<x-modal id="stock" title="Correct stock"><form method="post" action="">@csrf<p data-text="what"></p><div class="g2"><label class="f">Change<small>5 adds, -2 takes away</small><input type="number" name="change" required></label><label class="f">Why<small>&nbsp;</small><select name="reason"><option value="opening">Already had these</option><option value="count">Count correction</option><option value="damaged">Damaged or lost</option><option value="gift">Gift or sample</option></select></label></div><label class="f">What one costs to make<small>Only when adding. Used to work out profit.</small><input type="number" step="any" min="0" name="unit_cost"></label><label class="f">Note<input name="note" maxlength="300"></label><button class="btn">Save</button></form></x-modal>@endif
@endsection
