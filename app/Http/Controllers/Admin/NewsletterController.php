<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\NewsletterMail;
use App\Models\{Newsletter, Post, Subscriber};
use App\Support\{Html, Media, Newsletters, Once, Pop};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/** Editors write newsletters and test them. Only admins see the addresses and press Send. */
class NewsletterController extends Controller
{
    public function index()
    {
        return view('admin.newsletters', ['letters' => Newsletter::with('user')->orderByRaw("case status when 'sending' then 0 when 'draft' then 1 else 2 end")->latest('id')->paginate(20),
            'people' => Subscriber::active()->count(), 'new' => Subscriber::active()->where('created_at', '>=', now()->subDays(30))->count(), 'left' => Subscriber::whereNotNull('left_at')->count()]);
    }

    public function create(Request $request)
    {
        $letter = new Newsletter;
        // Started from a blog post: its words and picture, with a link to read it all
        if ($post = Post::live()->find($request->query('post'))) {
            $letter->fill(['subject' => $post->title, 'intro' => $post->summary(150), 'photo' => $post->photoPath(),
                'body' => '<p>' . e($post->summary(400)) . '</p><p><a href="' . e(route('blog.post', $post)) . '">Read the whole story</a></p>']);
        }

        return Pop::show('admin.newsletter', ['letter' => $letter, 'post' => $post?->id], 'admin.newsletters');
    }

    public function edit(Newsletter $letter)
    {
        $this->draft($letter);

        return Pop::show('admin.newsletter', ['letter' => $letter, 'post' => null], 'admin.newsletters');
    }

    public function store(Request $request)
    {
        $data = $this->data($request);
        Once::run($request->input('token'), function () use ($request, $data) {
            $from = $request->boolean('no_photo') ? null : Post::live()->find($request->input('post'))?->photoPath();

            return Newsletter::create($data + ['user_id' => auth()->id(), 'photo' => $request->hasFile('photo') ? Media::store($request->file('photo'), 'blog') : $from])->id;
        });

        return Pop::saved(route('admin.newsletters'), 'Newsletter saved as a draft. Send yourself a test before it goes out.');
    }

    public function update(Request $request, Newsletter $letter)
    {
        $this->draft($letter);
        $letter->fill($this->data($request));
        if ($request->hasFile('photo')) {
            $letter->photo = Media::store($request->file('photo'), 'blog');
        } elseif ($request->boolean('no_photo')) {
            $letter->photo = null;
        }
        $letter->save();

        return Pop::saved(route('admin.newsletters'), 'Newsletter saved.');
    }

    public function destroy(Newsletter $letter)
    {
        $this->draft($letter);
        $letter->delete();

        return back()->with('status', 'Draft removed.');
    }

    /** What people will see, in the browser */
    public function show(Newsletter $letter) { return (new NewsletterMail($letter))->render(); }

    public function test(Newsletter $letter)
    {
        $me = auth()->user()->email;
        if (config('mail.default') === 'log') {
            throw ValidationException::withMessages(['mail' => 'Email is not set up yet: MAIL_MAILER is "log" in the .env file, so nothing leaves the server.']);
        }
        try {
            Mail::to($me)->send(new NewsletterMail($letter));
        } catch (\Throwable $e) {
            report($e);
            throw ValidationException::withMessages(['mail' => 'The test could not be sent: ' . mb_substr($e->getMessage(), 0, 200)]);
        }

        return back()->with('status', "A test was sent to {$me}. Check the inbox and the spam folder.");
    }

    public function start(Newsletter $letter)
    {
        Newsletters::start($letter);

        return back();
    }

    /** Called again and again by the page while it is open */
    public function next(Newsletter $letter) { return response()->json(Newsletters::sendSome($letter)); }

    /* The people */

    public function people(Request $request)
    {
        $q = trim((string) $request->query('q'));

        return view('admin.subscribers', ['q' => $q, 'left' => $left = $request->boolean('left'), 'people' => Subscriber::when($left, fn ($w) => $w->whereNotNull('left_at'), fn ($w) => $w->active())
            ->when($q !== '', fn ($w) => $w->where('email', 'like', "%{$q}%"))->latest('id')->paginate(50)->withQueryString()]);
    }

    public function add(Request $request)
    {
        $text = $request->validate(['emails' => ['required', 'string', 'max:100000'], 'agreed' => ['accepted']], ['agreed.accepted' => 'Only add people who agreed to get your newsletter.'])['emails'];
        $n = ['added' => 0, 'there' => 0, 'left' => 0, 'bad' => 0];
        foreach (array_unique(array_filter(array_map(fn ($e) => mb_strtolower(trim($e, " \t<>\"'")), preg_split('/[\s,;]+/', $text)))) as $email) {
            if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 160) {
                $n['bad']++;
            } elseif ($s = Subscriber::where('email', $email)->first()) {
                $n[$s->left_at ? 'left' : 'there']++;       // someone who left is never put back by us
            } else {
                Subscriber::create(['email' => $email, 'source' => 'Added by hand']);
                $n['added']++;
            }
        }
        $more = array_filter([$n['there'] ? "{$n['there']} already on the list" : null, $n['left'] ? "{$n['left']} had unsubscribed, so they were left out" : null, $n['bad'] ? "{$n['bad']} not a proper email address" : null]);

        return Pop::saved(route('admin.subscribers'), "{$n['added']} added" . ($more ? ', ' . implode(', ', $more) : '') . '.');
    }

    public function remove(Subscriber $subscriber)
    {
        $subscriber->delete();

        return back()->with('status', "{$subscriber->email} was removed for good.");
    }

    public function csv()
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Email', 'Joined', 'From'], escape: '');
            foreach (Subscriber::active()->orderBy('id')->lazy() as $s) {
                fputcsv($out, [preg_match('/^[=+\-@]/', $s->email) ? "'" . $s->email : $s->email, $s->created_at->format('Y-m-d'), $s->source], escape: '');
            }
        }, 'amka-subscribers.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function draft(Newsletter $letter): void
    {
        if (! $letter->isDraft()) {
            throw ValidationException::withMessages(['status' => 'This newsletter has already gone out, so it can\'t be changed.']);
        }
    }

    private function data(Request $request): array
    {
        $d = $request->validate(['token' => ['nullable', 'regex:/^[a-f0-9]{40}$/'], 'subject' => ['required', 'string', 'max:160'], 'intro' => ['nullable', 'string', 'max:200'],
            'body' => ['nullable', 'string', 'max:200000'], 'photo' => Media::RULE, 'post' => ['nullable', 'integer']]);
        $body = Html::clean($d['body'] ?? '');
        if (Html::text($body) === '' && ! Html::photos($body)) {
            throw ValidationException::withMessages(['body' => 'Write something first.']);
        }

        return ['subject' => preg_replace('/\s+/', ' ', $d['subject']), 'intro' => $d['intro'] ?? null, 'body' => $body];
    }
}
