@extends('admin.layout')
@section('title', 'Newsletter')
@section('content')
@php $boss = auth()->user()->can_do(); $who = fn ($n) => $n . ($n === 1 ? ' person' : ' people'); @endphp
<div class="bar"><div><h1>Newsletter</h1><p class="soft">Email the people who subscribed in the shop.</p></div><a class="btn" data-pop href="{{ route('admin.newsletters.create') }}">Write a newsletter</a></div>
@include('admin.newsletter-tabs', ['at' => 'letters'])
<div class="nums"><div><b>{{ number_format($people) }}</b><span>subscribed now</span></div><div><b>{{ number_format($new) }}</b><span>joined in the last 30 days</span></div><div><b>{{ number_format($left) }}</b><span>unsubscribed</span></div></div>
@foreach ($letters->where('status', 'sending') as $n)@php $x = $n->counts(); @endphp
<section class="card" @if ($boss && $loop->first) data-sending="{{ route('admin.newsletters.next', $n) }}" @endif><div class="bar"><h2>Sending “{{ $n->subject }}”</h2><button type="button" class="btn" hidden>Carry on</button></div><div class="sendbar"><i style="width:{{ $x['total'] ? round(($x['sent'] + $x['failed']) / $x['total'] * 100) : 0 }}%"></i></div><p data-say role="status">{{ $x['sent'] }} of {{ $x['total'] }} sent</p><p class="soft">{{ $boss ? 'Keep this page open. If you close it, sending waits and carries on when you come back.' : 'It carries on while an admin has this page open.' }}</p></section>@endforeach
<section class="card flush"><div class="scroll"><table class="phone"><tbody>
@forelse ($letters as $n)@php $x = $n->isDraft() ? null : $n->counts(); @endphp <tr><td><b>{{ $n->subject }}</b><br><span class="soft">{{ ($n->sent_at ?? $n->created_at)->format('j M Y') }}{{ $n->user ? ', ' . $n->user->name : '' }}{{ $x ? ', sent to ' . $who($x['sent']) : '' }}{{ $x && $x['failed'] ? ', ' . $x['failed'] . ' not reached' : '' }}</span></td>
<td class="r"><span class="tag {{ ['sent' => 'ok', 'sending' => 'warn'][$n->status] ?? '' }}">{{ $n::STATUS[$n->status] }}</span></td>
<td class="r"><div class="acts"><a class="btn alt" href="{{ route('admin.newsletters.show', $n) }}" target="_blank">Look</a>@if ($n->isDraft())<a class="btn alt" data-pop href="{{ route('admin.newsletters.edit', $n) }}">Edit</a><form method="post" action="{{ route('admin.newsletters.test', $n) }}">@csrf<button class="btn alt">Test to me</button></form>@if ($boss)<form method="post" action="{{ route('admin.newsletters.start', $n) }}" data-confirm="Send “{{ $n->subject }}” to {{ $who($people) }} now? It can't be called back.">@csrf<button class="btn" @disabled(! $people)>Send</button></form>@endif<form method="post" action="{{ route('admin.newsletters.destroy', $n) }}" data-confirm="Remove this draft?">@csrf @method('DELETE')<button class="btn red">Remove</button></form>@endif</div></td></tr>
@empty<tr><td class="soft">No newsletters yet. Press Write a newsletter, or “Email it” next to a blog post.</td></tr>@endforelse
</tbody></table></div></section>@include('admin.pager', ['p' => $letters])
@unless ($boss)<p class="soft">You can write and test. An admin sends it.</p>@endunless
@endsection
