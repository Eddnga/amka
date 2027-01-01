@php $x = $d ?? null; @endphp
<label class="f">Name<input name="name" value="{{ $x?->name }}" required maxlength="120"></label>
<div class="g2"><label class="f">Phone<input type="tel" name="phone" value="{{ $x?->phone }}" maxlength="40"></label><label class="f">Email<input type="email" name="email" value="{{ $x?->email }}" maxlength="160"></label></div>
<label class="f">What they make<small>Bridal, kitenge, leather</small><input name="craft" value="{{ $x?->craft }}" maxlength="120"></label>
<label class="f">Notes<input name="notes" value="{{ $x?->notes }}" maxlength="1000"></label>
