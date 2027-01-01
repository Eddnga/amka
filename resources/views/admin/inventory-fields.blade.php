@php $i = $item ?? null; @endphp
<label class="f">Name<input name="name" value="{{ $i?->name }}" required maxlength="160"></label>
<div class="g2"><label class="f">Category<small>Tools, machines, packaging</small><input name="category" value="{{ $i?->category }}" list="invcats" maxlength="60"></label><label class="f">Code<small>Scan or type it, optional</small><input name="code" value="{{ $i?->code }}" maxlength="60" autocomplete="off"></label></div>
<div class="g2"><label class="f">Counted in<small>pcs, packets, sets</small><input name="unit" value="{{ $i?->unit ?? 'pcs' }}" required maxlength="20"></label>@if (! $i)<label class="f">In the store now<small>&nbsp;</small><input type="number" step="any" min="0" name="quantity"></label>@else<label class="f">Kept where<small>Shelf or room</small><input name="location" value="{{ $i->location }}" maxlength="120"></label>@endif</div>
<div class="g2"><label class="f">Warn me at<small>0 means never</small><input type="number" step="any" min="0" name="low_level" value="{{ $i?->low_level ?? 0 }}"></label><label class="f">Cost of one<small>KSh, optional</small><input type="number" step="any" min="0" name="unit_cost" value="{{ $i?->unit_cost }}"></label></div>
@if (! $i)<label class="f">Kept where<small>Shelf or room</small><input name="location" maxlength="120"></label>@endif
<label class="check"><input type="checkbox" name="returnable" value="1" @checked($i?->returnable)>It must be brought back after use</label>
<label class="f">Notes<input name="notes" value="{{ $i?->notes }}" maxlength="1000"></label>
<datalist id="invcats">@foreach ($categories as $k)<option value="{{ $k }}">@endforeach</datalist>
