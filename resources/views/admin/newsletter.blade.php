<x-pop :title="$letter->exists ? 'Edit newsletter' : 'Write a newsletter'" wide start="blog">
<form method="post" action="{{ $letter->exists ? route('admin.newsletters.update', $letter) : route('admin.newsletters.store') }}" data-send data-photo="{{ route('admin.blog.photo') }}" data-kit="{{ asset('vendor/summernote') }}">@csrf @if ($letter->exists)@method('PUT')@endif
@if ($post)<input type="hidden" name="post" value="{{ $post }}">@endif
<label class="f">Subject<input name="subject" value="{{ $letter->subject }}" required maxlength="160"></label>
<label class="f">Short line after the subject<small>Shown in the inbox before the email is opened, optional</small><input name="intro" value="{{ $letter->intro }}" maxlength="200"></label>
<div class="f" style="display:grid;gap:5px"><b id="body-l">The newsletter</b><textarea name="body" id="body" aria-labelledby="body-l" style="min-height:280px">{{ \App\Support\Html::edit((string) $letter->body) }}</textarea></div>
<div class="g2"><label class="f">Picture at the top<input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>@if ($letter->photo)<div class="bar" style="justify-content:start"><img class="thumb" src="{{ \App\Support\Media::url($letter->photo) }}" alt="Picture now"><label class="check"><input type="checkbox" name="no_photo" value="1">Leave this picture out</label></div>@endif</div>
<p class="oops red" role="alert" hidden></p><button class="btn" data-save>Save as draft</button>
</form></x-pop>
