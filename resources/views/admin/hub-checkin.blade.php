@php $dayPlans = $plans->where('active', true)->where('period', 'day'); @endphp
<x-modal id="checkin" title="Check in"><form method="post" data-send>@csrf @if ($list)<input type="hidden" name="from_list" value="1">@endif<h3 data-text="who">{{ $who ?? '' }}</h3>
@if ($dayPlans->isEmpty())<p class="amber">There is no daily price yet. Book a month or year first, or ask an admin to add a daily price.</p>@else
<label class="f">Charge for today<small>Only once a day, even if they go out and come back</small><select name="plan_id">@foreach ($dayPlans as $p)<option value="{{ $p->id }}">{{ $p->label() }}</option>@endforeach</select></label>
@if (auth()->user()->can_do('cashier'))@include('admin.hub-pay')@endif @endif
<p class="oops red" role="alert" hidden></p><button class="btn" data-save>Check in</button></form></x-modal>
