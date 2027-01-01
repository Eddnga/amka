@extends('admin.layout')
@section('title', 'Subscribers')
@section('content')
<div class="bar"><div><h1>Newsletter</h1><p class="soft">People who asked for your emails.</p></div><div class="acts"><a class="btn alt" href="{{ route('admin.subscribers.csv') }}">Download for Excel</a><button class="btn" data-open="addpeople">Add people</button></div></div>
@include('admin.newsletter-tabs', ['at' => 'people'])
<form class="find" role="search"><input type="search" name="q" value="{{ $q }}" placeholder="Find an email" aria-label="Find an email">@if ($left)<input type="hidden" name="left" value="1">@endif<button class="btn alt">Search</button><a href="{{ route('admin.subscribers', $left ? [] : ['left' => 1]) }}">{{ $left ? 'Show who is subscribed' : 'Show who unsubscribed' }}</a></form>
<section class="card flush"><div class="scroll"><table class="phone"><tbody>
@forelse ($people as $s)<tr><td><b style="overflow-wrap:anywhere">{{ $s->email }}</b><br><span class="soft">{{ $s->source }}</span></td><td class="r">{{ $left ? 'Left ' . $s->left_at->format('j M Y') : 'Joined ' . $s->created_at->format('j M Y') }}</td><td class="r"><form method="post" action="{{ route('admin.subscribers.remove', $s) }}" data-confirm="Remove {{ $s->email }} for good?">@csrf @method('DELETE')<button class="btn red">Remove</button></form></td></tr>
@empty<tr><td class="soft">{{ $q !== '' ? 'Nobody matches.' : ($left ? 'Nobody has unsubscribed.' : 'Nobody yet. The sign-up box is at the bottom of every page in the shop.') }}</td></tr>@endforelse
</tbody></table></div></section>@include('admin.pager', ['p' => $people])
<x-modal id="addpeople" title="Add people"><form method="post" action="{{ route('admin.subscribers.add') }}" data-send>@csrf<label class="f">Email addresses<small>One per line, or paste a list</small><textarea name="emails" required style="min-height:150px"></textarea></label><label class="check"><input type="checkbox" name="agreed" value="1">They all agreed to get our newsletter</label><p class="oops red" role="alert" hidden></p><button class="btn" data-save>Add them</button></form></x-modal>
@endsection
