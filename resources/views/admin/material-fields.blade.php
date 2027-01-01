<label class="f">Name<input name="name" value="{{ $material->name ?? '' }}" required maxlength="160" placeholder="e.g. Kitenge fabric"></label>
<div class="g2"><label class="f">Counted in<input name="unit" list="units" value="{{ $material->unit ?? '' }}" required maxlength="20" placeholder="metres"></label><label class="f">Warn when below<input type="number" step="any" min="0" name="low_stock" value="{{ $material->low_stock ?? 0 }}" required></label></div>
<datalist id="units">@foreach (\App\Models\Material::UNITS as $u)<option value="{{ $u }}">@endforeach</datalist>
