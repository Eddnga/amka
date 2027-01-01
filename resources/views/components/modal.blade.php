@props(['id', 'title', 'open' => false])
<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-t" @if ($open) data-open-now @endif>
    <div class="head"><h2 id="{{ $id }}-t">{{ $title }}</h2><button type="button" class="x" data-close aria-label="Close" style="color:inherit">{!! \App\Support\Icons::admin('x') !!}</button></div>
    {{ $slot }}
</dialog>
