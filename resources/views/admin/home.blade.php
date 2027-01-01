@extends('admin.layout')
@section('title', 'Today')
@section('content')
<div class="bar"><h1>{{ now()->format('l j F') }}</h1><div class="acts">
    @if ($makes)<a class="btn alt" href="{{ route('admin.batches', ['qty' => 1]) }}">Plan a batch</a>@endif
    @if ($sells)<a class="btn" href="{{ route('admin.pos') }}">Open the POS</a>@endif</div></div>
@if ($sells)
<div class="nums">
    <div><b>{{ money($today) }}</b><span>sold today, {{ $todayCount }} {{ $todayCount === 1 ? 'order' : 'orders' }}</span></div>
    <div><b>{{ money($month) }}</b><span>sold in {{ now()->format('F') }}</span></div>
    <div><b>{{ money($owed) }}</b><span>still to be paid</span></div>
    <div><b>{{ $newCount }}</b><span>new online {{ $newCount === 1 ? 'order' : 'orders' }} to answer</span></div>
</div>
@if ($received->isNotEmpty())<p class="soft">Received today: @foreach ($received as $m => $t)<b style="color:var(--deep)">{{ \App\Models\Payment::METHODS[$m] ?? $m }} {{ money($t) }}</b>@if (! $loop->last), @endif @endforeach</p>@endif
@endif
<div class="cols">
@if ($sells)
<section class="card flush"><div class="bar"><h2>Orders waiting</h2><a href="{{ route('admin.orders') }}">All orders</a></div>
    @if ($waiting->isEmpty())<p class="soft" style="padding:0 20px 20px">No orders are waiting.</p>@else
    <table><tbody>@foreach ($waiting as $o)<tr><td><a href="{{ route('admin.orders.show', $o) }}"><b>{{ $o->number }}</b></a><br><span class="soft">{{ $o->customer }}, {{ $o->created_at->diffForHumans() }}</span></td><td class="r">{{ money($o->total) }}<br><span class="tag {{ $o->status }}">{{ $o::STATUS[$o->status] }}</span></td></tr>@endforeach</tbody></table>@endif
</section>
@endif
@if ($makes)
<section class="card flush"><div class="bar"><h2>In production</h2><a href="{{ route('admin.batches') }}">Production board</a></div>
    @if ($batches->isEmpty())<p class="soft" style="padding:0 20px 20px">Nothing is being made right now.</p>@else
    <table><tbody>@foreach ($batches as $b)<tr><td><a href="{{ route('admin.batches.show', $b) }}"><b>{{ $b->variant->label() }}</b></a><br><span class="soft">{{ $b->code }}, {{ $b->planned }} pcs</span></td><td class="r"><span class="tag {{ $b->status }}">{{ $b->stage ?? 'Planned' }}</span>@if ($b->due_on)<br><span class="{{ $b->isLate() ? 'red' : 'soft' }}">{{ $b->isLate() ? 'Late, due' : 'Due' }} {{ $b->due_on->format('j M') }}</span>@endif</td></tr>@endforeach</tbody></table>@endif
</section>
<section class="card flush"><div class="bar"><h2>Running low</h2></div>
    @if ($lowMaterials->isEmpty() && $lowProducts->isEmpty())<p class="soft" style="padding:0 20px 20px">Nothing is running low.</p>@else
    <table><tbody>
    @foreach ($lowMaterials as $m)<tr><td><a href="{{ route('admin.materials.show', $m) }}">{{ $m->name }}</a><br><span class="soft">Material</span></td><td class="r"><b class="{{ $m->stock <= 0 ? 'red' : 'amber' }}">{{ qty($m->stock) }} {{ $m->unit }}</b></td></tr>@endforeach
    @foreach ($lowProducts as $p)<tr><td><a href="{{ route('admin.products.edit', $p) }}">{{ $p->name }}</a><br><span class="soft">Product</span></td><td class="r"><b class="{{ $p->stock() <= 0 ? 'red' : 'amber' }}">{{ qty($p->stock()) }} pcs</b></td></tr>@endforeach
    </tbody></table>@endif
</section>
@endif
@if ($needsWords->isNotEmpty())
<section class="card flush"><div class="bar"><h2>Products that need words or a photo</h2></div>
    <table><tbody>@foreach ($needsWords as $p)<tr><td><a href="{{ route('admin.products.edit', $p) }}">{{ $p->name }}</a></td><td class="r soft">{{ collect([$p->photo() ? null : 'No photo', $p->description ? null : 'No description'])->filter()->implode(', ') }}</td></tr>@endforeach</tbody></table>
</section>
@endif
</div>
@if (! $sells && ! $makes)<div class="acts"><a class="btn" href="{{ route('admin.content') }}">Edit the shop's words and pictures</a><a class="btn alt" href="{{ route('admin.products.index') }}">Edit product descriptions</a></div>@endif
@endsection
