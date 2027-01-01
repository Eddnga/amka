<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Newsletter, Post};
use App\Support\{Html, Media, Once, Pop};
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class BlogController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));

        return view('admin.blog', ['q' => $q, 'posts' => Post::with('user')->when($q !== '', fn ($w) => $w->where('title', 'like', "%{$q}%"))
            ->orderBy('live')->orderByDesc('goes_live_at')->latest('id')->paginate(30)->withQueryString()]);
    }

    public function create() { return Pop::show('admin.post', ['post' => new Post], 'admin.blog'); }

    public function edit(Post $post) { return Pop::show('admin.post', ['post' => $post], 'admin.blog'); }

    public function store(Request $request)
    {
        $data = $this->data($request);
        Once::run($request->input('token'), function () use ($request, $data) {
            $post = new Post($data + ['user_id' => auth()->id(), 'photo' => $request->hasFile('photo') ? Media::store($request->file('photo'), 'blog') : null]);
            $post->slug = Post::uniqueSlug($data['title']);
            $post->save();

            return $post->id;
        });

        return Pop::saved(route('admin.blog'), $data['live'] ? 'Post saved. Readers see it from ' . $data['goes_live_at']->format('j M Y') . '.' : 'Draft saved. Only staff can see it.');
    }

    /** The web address stays the same when the title changes, so links people shared keep working */
    public function update(Request $request, Post $post)
    {
        $data = $this->data($request, $post);
        $before = $this->pictures($post);
        $post->fill($data);
        $post->photo = Media::replace($request->file('photo'), null, 'blog') ?? ($request->boolean('no_photo') ? null : $post->photo);
        $post->save();
        $this->tidy(array_diff($before, $this->pictures($post)));

        return Pop::saved(route('admin.blog'), 'Post saved.');
    }

    public function destroy(Post $post)
    {
        $pictures = $this->pictures($post);
        $post->delete();
        $this->tidy($pictures);

        return redirect()->route('admin.blog')->with('status', "“{$post->title}” was removed.");
    }

    /** A picture put into the writing */
    public function photo(Request $request)
    {
        $request->validate(['photo' => ['required', ...array_slice(Media::RULE, 1)]]);

        return response()->json(['url' => Media::url(Media::store($request->file('photo'), 'blog'))]);
    }

    private function data(Request $request, ?Post $post = null): array
    {
        $d = $request->validate([
            'token' => ['nullable', 'regex:/^[a-f0-9]{40}$/'], 'title' => ['required', 'string', 'max:160'], 'intro' => ['nullable', 'string', 'max:300'],
            'body' => ['nullable', 'string', 'max:400000'], 'byline' => ['nullable', 'string', 'max:120'], 'date' => ['nullable', 'date'], 'photo' => Media::RULE,
        ], ['body.max' => 'This post is too long, or a picture was pasted into it. Add pictures with the picture button.']);
        $body = Html::clean($d['body'] ?? '');
        if (Html::text($body) === '' && ! Html::photos($body)) {
            throw ValidationException::withMessages(['body' => 'Write something first.']);
        }
        $date = isset($d['date']) ? \Illuminate\Support\Carbon::parse($d['date'])->startOfDay() : null;
        // Keep the exact time when the day was not changed
        $at = $date && $post?->goes_live_at?->isSameDay($date) ? $post->goes_live_at : ($date && ! $date->isToday() ? $date : now());

        return ['title' => $d['title'], 'intro' => $d['intro'] ?? null, 'body' => $body, 'byline' => $d['byline'] ?? null, 'live' => $request->boolean('live'), 'goes_live_at' => $at];
    }

    private function pictures(Post $post): array { return array_values(array_filter([$post->photo, ...Html::photos($post->body)])); }

    /** Delete pictures no other post or newsletter uses (sent emails still load them from here) */
    private function tidy(array $paths): void
    {
        foreach ($paths as $p) {
            if (! Post::where('photo', $p)->orWhere('body', 'like', '%' . $p . '%')->exists()
                && ! Newsletter::where('photo', $p)->orWhere('body', 'like', '%' . $p . '%')->exists()) {
                Media::delete($p);
            }
        }
    }
}
