@extends('admin.layout')
@section('title', 'Blog')
@section('content')
<div class="bar"><div><h1>Blog</h1><p class="soft">Stories and news on the shop's website.</p></div><div class="acts"><a class="btn alt" href="{{ route('blog') }}" target="_blank">See the blog</a><a class="btn" data-pop href="{{ route('admin.blog.create') }}">Write a post</a></div></div>
@if ($posts->isEmpty() && $q === '')<section class="card"><h2>Write the first post</h2><p class="soft">A new product, a graduation, how a bag is made. The Blog link appears in the shop once a post is on the site.</p></section>@else
<form class="find" role="search"><input type="search" name="q" value="{{ $q }}" placeholder="Find a post" aria-label="Find a post"><button class="btn alt">Search</button>@if ($q !== '')<a href="{{ route('admin.blog') }}">Show all</a>@endif</form>
<section class="card flush"><div class="scroll"><table class="phone"><tbody>
@forelse ($posts as $p)<tr><td><div class="postrow">@if ($p->photoUrl())<img class="thumb" src="{{ $p->photoUrl() }}" alt="" loading="lazy">@endif<div><a data-pop href="{{ route('admin.blog.edit', $p) }}"><b>{{ $p->title }}</b></a><br><span class="soft">{{ $p->goes_live_at?->format('j M Y') }}{{ $p->user ? ', ' . $p->user->name : '' }}</span></div></div></td>
<td class="r"><span class="tag {{ $p->isLive() ? 'ok' : ($p->live ? 'warn' : '') }}">{{ $p->state() }}</span></td>
<td class="r"><div class="acts"><a class="btn alt" href="{{ route('blog.post', $p) }}" target="_blank">{{ $p->isLive() ? 'View' : 'Preview' }}</a><a class="btn alt" data-pop href="{{ route('admin.blog.edit', $p) }}">Edit</a>@if ($p->isLive())<a class="btn alt" data-pop href="{{ route('admin.newsletters.create', ['post' => $p->id]) }}">Email it</a>@endif<form method="post" action="{{ route('admin.blog.destroy', $p) }}" data-confirm="Remove “{{ $p->title }}” for good?">@csrf @method('DELETE')<button class="btn red">Remove</button></form></div></td></tr>
@empty<tr><td class="soft">No post matches.</td></tr>@endforelse
</tbody></table></div></section>@include('admin.pager', ['p' => $posts]) @endif
@endsection
