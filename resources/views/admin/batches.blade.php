@extends('admin.layout')
@section('title', 'Production')
@section('content')
<div class="bar"><h1>Production</h1>@if ($products->isNotEmpty())<button class="btn" data-open="plan">Plan a batch</button>@endif</div>
@if ($products->isEmpty())<section class="card"><h2>Add a product first</h2><p class="soft">A batch makes a number of pieces of one product.</p><a class="btn" data-pop href="{{ route('admin.products.create') }}">Add a product</a></section>@else
<div class="board">
@foreach (collect(['' => 'Planned'])->merge($stages->mapWithKeys(fn ($s) => [$s => $s])) as $key => $label)
@php $jobs = $key === '' ? $open->where('status', 'planned') : $open->where('status', 'active')->where('stage', $key); @endphp
<section class="lane"><h2><span>{{ $label }}</span><span class="soft">{{ $jobs->count() ?: '' }}</span></h2>@foreach ($jobs as $b)<a class="job" href="{{ route('admin.batches.show', $b) }}"><b>{{ $b->variant->label() }}</b><span>{{ $b->planned }} pcs, {{ $b->code }}</span>@if ($b->team)<span class="soft">{{ $b->team }}</span>@endif @if ($b->due_on)<span class="{{ $b->isLate() ? 'red' : 'soft' }}">{{ $b->isLate() ? 'Late, due' : 'Due' }} {{ $b->due_on->format('j M') }}</span>@endif</a>@endforeach</section>
@endforeach</div>
@if ($done->isNotEmpty())<section class="card flush"><div class="bar"><h2>Finished</h2></div><div class="scroll"><table><thead><tr><th>Batch</th><th>Product</th><th>Finished</th><th class="r">Good</th><th class="r">Rejected</th><th class="r">Cost each</th></tr></thead><tbody>@foreach ($done as $b)<tr><td><a href="{{ route('admin.batches.show', $b) }}"><b>{{ $b->code }}</b></a></td><td>{{ $b->variant->label() }}</td>@if ($b->status === 'cancelled')<td colspan="4"><span class="tag cancelled">Cancelled</span></td>@else<td>{{ $b->finished_at->format('j M Y') }}</td><td class="r">{{ $b->good }}</td><td class="r">{{ $b->rejected }}</td><td class="r">{{ $b->good ? money($b->unitCost()) : 'None' }}</td>@endif</tr>@endforeach</tbody></table></div></section>@include('admin.pager', ['p' => $done])@endif
<x-modal id="plan" title="Plan a batch" :open="isset($prefill['qty'])"><form method="post" action="{{ route('admin.batches.store') }}">@csrf
@if (! empty($prefill['order']))<input type="hidden" name="order_id" value="{{ $prefill['order'] }}"><p>For an order that is waiting.</p>@endif
<label class="f">Product<select name="variant_id" required>@foreach ($products as $p)@foreach ($p->variants as $v)<option value="{{ $v->id }}" @selected($v->id == ($prefill['variant'] ?? 0))>{{ $p->name }}{{ $v->name === 'Standard' ? '' : ' · ' . $v->name }}</option>@endforeach @endforeach</select></label>
<div class="g2"><label class="f">How many<input type="number" min="1" name="planned" value="{{ $prefill['qty'] ?? '' }}" required></label><label class="f">Needed by<input type="date" name="due_on"></label></div>
<label class="f">Team<small>Only staff see this. Use a team name, not a survivor's full name.</small><input name="team" maxlength="120" placeholder="e.g. Tailoring A"></label><label class="f">Note<textarea name="note" maxlength="1000"></textarea></label><button class="btn">Plan batch</button></form></x-modal>@endif
@endsection
