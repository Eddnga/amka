@extends('admin.layout')
@section('title', 'Today')
@section('content')
@php $ico = fn ($n) => \App\Support\Icons::admin($n, 22); $hour = now()->hour; @endphp
<section class="hello"><div><h1>{{ $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening') }}, {{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }}</h1>
<p>{{ now()->format('l j F') }}@if ($sells). {{ $newCount ? $newCount . ($newCount === 1 ? ' new order is' : ' new orders are') . ' waiting for an answer.' : 'No new orders to answer.' }}@endif</p></div>
<div class="acts">@if ($sells)<a class="btn sun" href="{{ route('admin.pos') }}">{!! $ico('grid') !!}Open the POS</a>@endif @if ($makes)<a class="btn white" href="{{ route('admin.batches', ['qty' => 1]) }}">{!! $ico('bolt') !!}Plan a batch</a>@endif
@if ($stores && ! $makes)<a class="btn sun" data-pop href="{{ route('admin.inventory.desk') }}">{!! $ico('pen') !!}Open the store desk</a>@endif
@if (auth()->user()->role === 'editor')<a class="btn sun" href="{{ route('admin.content') }}">{!! $ico('type') !!}Edit shop content</a><a class="btn white" href="{{ route('admin.products.index') }}">{!! $ico('box') !!}Edit products</a><a class="btn white" data-pop href="{{ route('admin.blog.create') }}">{!! $ico('edit') !!}Write a post</a>@endif</div></section>
@if ($sells)
<div class="kpis">
    <div><i>{!! $ico('trend') !!}</i><b>{{ money($today) }}</b><span>sold today, {{ $todayCount }} {{ $todayCount === 1 ? 'order' : 'orders' }}</span></div>
    <div><i>{!! $ico('calendar') !!}</i><b>{{ money($month) }}</b><span>sold in {{ now()->format('F') }}</span></div>
    <div><i>{!! $ico('file') !!}</i><b>{{ money($owed) }}</b><span>customers still owe</span></div>
    <a href="{{ route('admin.orders', ['tab' => 'new']) }}"><i>{!! $ico('inbox') !!}</i><b>{{ $newCount }}</b><span>new {{ $newCount === 1 ? 'order' : 'orders' }} to answer</span></a>
</div>
<div class="wide"><section class="card"><h2>Sales, last 14 days</h2><div class="days" role="img" aria-label="Sales each day: {{ $days->map(fn ($t, $d) => $d . ' ' . money($t))->implode(', ') }}">@foreach ($days as $d => $t)<div title="{{ $d }}: {{ money($t) }}"><i style="height:{{ $days->max() > 0 ? round($t / $days->max() * 100) : 0 }}%"></i><span>{{ \Illuminate\Support\Str::before($d, ' ') }}</span></div>@endforeach</div></section>
<section class="card"><h2>Received today</h2><div class="kv">@foreach (\App\Models\Payment::METHODS as $k => $l)<div><span>{{ $l }}</span><b>{{ money($received[$k] ?? 0) }}</b></div>@endforeach<div class="t"><span>Total</span><span>{{ money($received->sum()) }}</span></div></div></section></div>
@endif
<div class="cols">
@if ($sells)
<section class="card flush"><div class="bar"><h2>Orders waiting</h2><a href="{{ route('admin.orders') }}">All orders</a></div>
    @if ($waiting->isEmpty())<p class="soft" style="padding:0 20px 20px">No orders are waiting.</p>@else
    <table><tbody>@foreach ($waiting as $o)<tr><td><a href="{{ route('admin.orders.show', $o) }}"><b>{{ $o->number }}</b></a><br><span class="soft">{{ $o->customer }}, {{ $o->created_at->diffForHumans() }}</span></td><td class="r">{{ money($o->total) }}<br><span class="tag {{ $o->status }}">{{ $o::STATUS[$o->status] }}</span></td></tr>@endforeach</tbody></table>@endif
</section>
@endif
@if ($hubHere->isNotEmpty() || $hubCare->isNotEmpty())
<section class="card flush"><div class="bar"><h2>Designer hub</h2><a href="{{ route('admin.hub') }}">Open the hub</a></div><table><tbody>
    @if ($hubHere->isNotEmpty())<tr><td colspan="2"><b>{{ $hubHere->count() }} here now</b><br><span class="soft">{{ $hubHere->map(fn ($v) => $v->designer->name)->implode(', ') }}</span></td></tr>@endif
    @foreach ($hubCare as $d)<tr><td><a href="{{ route('admin.hub.designer', $d) }}"><b>{{ $d->name }}</b></a>@if ($d->lastStay()?->ends_on->between(today(), today()->addDays(7)))<br><span class="amber">{{ $d->lastStay()->name }} ends {{ $d->lastStay()->ends_on->format('j M') }}</span>@endif</td><td class="r">@if ($d->owes() > 0)<span class="tag bad">Owes {{ money($d->owes()) }}</span>@endif</td></tr>@endforeach</tbody></table></section>
@endif
@if ($makes)
<section class="card flush"><div class="bar"><h2>In production</h2><a href="{{ route('admin.batches') }}">Production board</a></div>
    @if ($batches->isEmpty())<p class="soft" style="padding:0 20px 20px">Nothing is being made right now.</p>@else
    <table><tbody>@foreach ($batches as $b)<tr><td><a href="{{ route('admin.batches.show', $b) }}"><b>{{ $b->variant->label() }}</b></a><br><span class="soft">{{ $b->code }}, {{ $b->planned }} pcs</span></td><td class="r"><span class="tag {{ $b->status }}">{{ $b->stage ?? 'Planned' }}</span>@if ($b->due_on)<br><span class="{{ $b->isLate() ? 'red' : 'soft' }}">{{ $b->isLate() ? 'Late, due' : 'Due' }} {{ $b->due_on->format('j M') }}</span>@endif</td></tr>@endforeach</tbody></table>@endif
</section>
@endif
@if ($stores)
@if ($asks->isNotEmpty() || $late->isNotEmpty())<section class="card flush"><div class="bar"><h2>The store</h2><a href="{{ route('admin.inventory') }}">Inventory</a></div><table><tbody>
    @foreach ($asks as $r)<tr><td><a href="{{ route('admin.inventory', ['tab' => 'requests']) }}"><b>{{ $r->item->amount($r->quantity) }} {{ $r->item->name }}</b></a><br><span class="soft">{{ $r->user->name }} asked {{ $r->created_at->diffForHumans() }}</span></td><td class="r"><span class="tag new">Asked</span></td></tr>@endforeach
    @foreach ($late as $r)<tr><td><a href="{{ route('admin.inventory', ['tab' => 'out']) }}"><b>{{ $r['item']->name }}</b></a><br><span class="soft">With {{ $r['name'] }}</span></td><td class="r"><span class="tag bad">Due {{ $r['due']->format('j M') }}</span></td></tr>@endforeach</tbody></table></section>@endif
<section class="card flush"><div class="bar"><h2>Running low</h2></div>
    @if ($lowMaterials->isEmpty() && $lowProducts->isEmpty() && $lowItems->isEmpty())<p class="soft" style="padding:0 20px 20px">Nothing is running low.</p>@else
    <table><tbody>
    @foreach ($lowMaterials as $m)<tr><td><a href="{{ route('admin.materials.show', $m) }}">{{ $m->name }}</a><br><span class="soft">Material</span></td><td class="r"><b class="{{ $m->stock <= 0 ? 'red' : 'amber' }}">{{ qty($m->stock) }} {{ $m->unit }}</b></td></tr>@endforeach
    @foreach ($lowItems as $i)<tr><td><a href="{{ route('admin.inventory.item', $i) }}">{{ $i->name }}</a><br><span class="soft">Store item</span></td><td class="r"><b class="{{ $i->quantity <= 0 ? 'red' : 'amber' }}">{{ $i->amount() }}</b></td></tr>@endforeach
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
@endsection
