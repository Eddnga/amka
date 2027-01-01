@php $free = $d->stayOn(today()); @endphp
@if ($free)<form method="post" action="{{ route('admin.hub.in', $d) }}">@csrf<input type="hidden" name="from_list" value="1"><button class="btn">Check in</button></form>
@else<button class="btn" data-open="checkin" data-action="{{ route('admin.hub.in', $d) }}" data-fill="{{ json_encode(['who' => $d->name]) }}">Check in</button>@endif
