<label class="f">Paper<select data-n="kind" name="kind">@foreach (\App\Models\Paper::KINDS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></label>
<label class="f">Its number<input data-n="number" name="number" maxlength="80" autocomplete="off"></label>
<label class="f">Photo or PDF<input type="file" data-n="file" name="file" @required($must ?? false) accept="image/jpeg,image/png,image/webp,application/pdf"></label>
