@extends('admin.layout')
@section('title', 'Materials')
@section('content')
<div class="bar"><h1>Materials</h1><div class="acts"><button class="btn alt" data-open="sups">Suppliers</button><button class="btn alt" data-open="newmat">Add a material</button>@if ($materials->isNotEmpty())<button class="btn" data-open="receive">Receive a delivery</button>@endif</div></div>
@if ($materials->isEmpty())<section class="card"><h2>Start with what you buy</h2><p class="soft">Add fabric, leather, thread, zips, anything you make things from. Then record each delivery, and production will take from it.</p></section>@else
<section class="card flush"><div class="scroll"><table><thead><tr><th>Material</th><th class="r">In the store</th><th class="r">Worth</th><th>State</th></tr></thead><tbody>
@foreach ($materials as $m)<tr><td><a href="{{ route('admin.materials.show', $m) }}"><b>{{ $m->name }}</b></a></td><td class="r">{{ qty($m->stock) }} {{ $m->unit }}</td><td class="r">{{ money($values[$m->id] ?? 0) }}</td><td>@if ($m->stock <= 0)<span class="tag bad">Finished</span>@elseif ($m->isLow())<span class="tag warn">Running low</span>@else<span class="tag ok">Enough</span>@endif</td></tr>@endforeach
</tbody></table></div></section>@endif
<x-modal id="newmat" title="Add a material"><form method="post" action="{{ route('admin.materials.store') }}">@csrf @include('admin.material-fields')<button class="btn">Add material</button></form></x-modal>
@include('admin.receive', ['only' => null])
<x-modal id="sups" title="Suppliers"><div class="body">
@foreach ($suppliers as $s)<form method="post" action="{{ route('admin.suppliers.update', $s) }}" style="padding:0 0 14px;border-bottom:1px solid var(--line)">@csrf @method('PUT')<div class="g2"><label class="f">Name<input name="name" value="{{ $s->name }}" required></label><label class="f">Phone<input name="phone" value="{{ $s->phone }}"></label></div><label class="f">Notes<input name="notes" value="{{ $s->notes }}"></label><input type="hidden" name="email" value="{{ $s->email }}"><div class="bar"><span class="soft">{{ $s->lots_count }} deliveries</span><button class="btn alt">Save</button></div></form>@endforeach
<form method="post" action="{{ route('admin.suppliers.store') }}" style="padding:0">@csrf<h3>New supplier</h3><div class="g2"><label class="f">Name<input name="name" required></label><label class="f">Phone<input name="phone"></label></div><label class="f">Notes<input name="notes"></label><button class="btn">Add supplier</button></form></div></x-modal>
@endsection
