@props(['title', 'wide' => false, 'start' => null])
<div class="popin {{ $wide ? 'big' : '' }}" @if ($start) data-start-with="{{ $start }}" @endif>
    <div class="head"><h2 id="pop-t">{{ $title }}</h2><button type="button" class="x" data-close aria-label="Close" style="color:inherit">{!! \App\Support\Icons::admin('x') !!}</button></div>
    <div class="body">{{ $slot }}</div>
</div>
