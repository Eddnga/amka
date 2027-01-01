<?php

namespace App\Http\Controllers;

use App\Models\Post;

class BlogController extends Controller
{
    public function index()
    {
        return view('site.blog', ['posts' => Post::live()->latest('goes_live_at')->latest('id')->paginate(13)]);
    }

    public function show(Post $post)
    {
        // Staff who write can look at a draft before anyone else
        abort_unless($post->isLive() || auth()->user()?->can_do('editor'), 404);

        return view('site.post', ['post' => $post, 'more' => Post::live()->whereKeyNot($post->id)->latest('goes_live_at')->take(3)->get()]);
    }
}
