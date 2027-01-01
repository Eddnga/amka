@php $top = max(1, collect($rows)->max() ?? 1); @endphp
@if (collect($rows)->isEmpty())<p class="soft">{{ $none ?? 'Nothing yet.' }}</p>@else<div class="rank">@foreach ($rows as $k => $n)<div><span>{{ $k }}</span><b>{{ number_format($n) }}</b><i style="width:{{ max(1, round($n / $top * 100)) }}%"></i></div>@endforeach</div>@endif
