@extends('admin.layout')
@section('title', 'Products')
@section('content')
@php $full = auth()->user()->can_do('production'); @endphp 
<div class="bar"><h1>Products</h1><div class="acts"><button class="btn alt" data-open="cats">Categories</button>@if ($full)<a class="btn" href="{{ route('admin.products.create') }}">Add a product</a>@endif</div></div>
@if ($products->isEmpty())<section class="card"><h2>Add your first product</h2><p class="soft">Give it a photo, a price and what it is made from. It shows in the shop and the POS straight away.</p></section>@else
<section class="card flush"><div class="scroll"><table><thead><tr><th></th><th>Product</th><th>Category</th><th class="r">Price</th><th class="r">In stock</th><th>Recipe</th><th>Shop</th></tr></thead><tbody>
@foreach ($products as $p)<tr><td><img class="thumb" src="{{ $p->photo() ?? asset('images/icon-512.png') }}" alt=""></td><td><a href="{{ route('admin.products.edit', $p) }}"><b>{{ $p->name }}</b></a>@if ($p->variants->count() > 1)<br><span class="soft">{{ $p->variants->pluck('name')->implode(', ') }}</span>@endif</td><td>{{ $p->category?->name ?? 'None' }}</td><td class="r">{{ $p->priceLabel() }}</td><td class="r"><b class="{{ $p->stock() <= 0 ? 'red' : ($p->isLow() ? 'amber' : '') }}">{{ qty($p->stock()) }}</b></td><td>{{ $p->recipe_count ? $p->recipe_count . ($p->recipe_count === 1 ? ' material' : ' materials') : 'Not set' }}</td><td><span class="tag {{ $p->published ? 'ok' : '' }}">{{ $p->published ? 'Showing' : 'Hidden' }}</span></td></tr>@endforeach
</tbody></table></div></section>@endif
<x-modal id="cats" title="Categories"><div class="body">
@foreach ($categories as $cat)<form method="post" action="{{ route('admin.categories.update', $cat) }}" class="rowline" style="padding:0;display:flex">@csrf @method('PUT')<label class="f" style="flex:3 1 0"><small>{{ $cat->products_count }} products</small><input name="name" value="{{ $cat->name }}" required aria-label="Name"></label><label class="f"><small>Order</small><input type="number" name="sort" value="{{ $cat->sort }}" min="0" aria-label="Order"></label><button class="btn alt" style="flex:0 0 auto">Save</button>@if ($full)<button class="x" form="del{{ $cat->id }}" aria-label="Remove {{ $cat->name }}">{!! \App\Support\Icons::admin('trash') !!}</button>@endif</form>
@if ($full)<form id="del{{ $cat->id }}" method="post" action="{{ route('admin.categories.destroy', $cat) }}" data-confirm="Remove the category {{ $cat->name }}?" style="display:none">@csrf @method('DELETE')</form>@endif @endforeach
<form method="post" action="{{ route('admin.categories.store') }}" class="rowline" style="padding:0;display:flex">@csrf<label class="f" style="flex:3 1 0">New category<input name="name" required maxlength="80"></label><button class="btn" style="flex:0 0 auto">Add</button></form>
</div></x-modal>
@endsection
