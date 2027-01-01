<x-pop :title="$post->exists ? 'Edit post' : 'Write a post'" wide start="blog">
<form method="post" action="{{ $post->exists ? route('admin.blog.update', $post) : route('admin.blog.store') }}" data-send data-photo="{{ route('admin.blog.photo') }}" data-kit="{{ asset('vendor/summernote') }}">@csrf @if ($post->exists)@method('PUT')@endif
<label class="f">Title<input name="title" value="{{ $post->title }}" required maxlength="160"></label>
<label class="f">Short intro<small>Shown in the list and when the post is shared, optional</small><input name="intro" value="{{ $post->intro }}" maxlength="300"></label>
<div class="f" style="display:grid;gap:5px"><b id="body-l">The post</b><textarea name="body" id="body" aria-labelledby="body-l" style="min-height:280px">{{ $post->exists ? \App\Support\Html::edit($post->body) : '' }}</textarea></div>
<div class="g2"><label class="f">Main photo<input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>@if ($post->photo)<div class="bar" style="justify-content:start"><img class="thumb" src="{{ \App\Support\Media::url($post->photo) }}" alt="Main photo now"><label class="check"><input type="checkbox" name="no_photo" value="1">Remove this photo</label></div>@endif</div>
<div class="g2"><label class="f">Written by<small>Empty shows {{ $c->shop_name }}</small><input name="byline" value="{{ $post->byline }}" maxlength="120"></label><label class="f">Date<small>A later date waits until then</small><input type="date" name="date" value="{{ ($post->goes_live_at ?? now())->toDateString() }}"></label></div>
<label class="check"><input type="checkbox" name="live" value="1" @checked($post->live)>Show it on the site. Leave off to keep it as a draft.</label>
<p class="soft">Use real names, faces or personal stories only when the person has agreed.</p>
<p class="oops red" role="alert" hidden></p><button class="btn" data-save>Save post</button>
</form></x-pop>
