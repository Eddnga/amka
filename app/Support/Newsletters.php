<?php

namespace App\Support;

use App\Mail\NewsletterMail;
use App\Models\{Newsletter, Subscriber};
use Illuminate\Support\Facades\{Cache, DB, Mail};
use Illuminate\Validation\ValidationException;

/**
 * Sends a newsletter in small groups while the Newsletter page is open, so it works on shared hosting without
 * scheduled jobs. It can be closed and carried on later: each person's line is ticked off as soon as their email has gone.
 */
class Newsletters
{
    private const GROUP = 5;

    /** Fix who gets it, then it can no longer be changed */
    public static function start(Newsletter $n): void
    {
        if (config('mail.default') === 'log') {
            throw ValidationException::withMessages(['mail' => 'Email is not set up yet: MAIL_MAILER is "log" in the .env file, so nothing leaves the server.']);
        }
        DB::transaction(function () use ($n) {
            if (! Newsletter::whereKey($n->id)->where('status', 'draft')->update(['status' => 'sending', 'started_at' => now()])) {
                throw ValidationException::withMessages(['status' => 'This newsletter was already sent.']);
            }
            $people = DB::table('newsletter_sends')->insertUsing(['newsletter_id', 'subscriber_id'], Subscriber::active()->selectRaw('? as n, id', [$n->id]));
            if (! $people) {
                throw ValidationException::withMessages(['status' => 'Nobody has subscribed yet.']);
            }
        });
    }

    /** @return array{total:int, sent:int, failed:int, waiting:int, done:bool, pause:?string} */
    public static function sendSome(Newsletter $n): array
    {
        // Two open pages must not both send to the same people
        $lock = Cache::lock('newsletter:' . $n->id, 120);
        $pause = null;
        if ($n->status === 'sending' && $lock->get()) {
            try {
                $pause = self::group($n);
            } finally {
                $lock->release();
            }
        }
        $c = $n->counts();
        if ($c['waiting'] === 0 && $n->status === 'sending') {
            $n->forceFill(['status' => 'sent', 'sent_at' => now()])->save();
        }

        return $c + ['done' => $n->status === 'sent', 'pause' => $pause];
    }

    private static function group(Newsletter $n): ?string
    {
        $max = max(1, (int) Content::get('newsletter_per_hour') ?: 100);
        $room = $max - DB::table('newsletter_sends')->where('sent_at', '>', now()->subHour())->count();
        if ($room <= 0) {
            return "Your limit of {$max} emails an hour is reached. Come back in a while and press Carry on.";
        }
        $wrong = null;
        foreach ($n->sends()->where('status', 'waiting')->orderBy('tries')->orderBy('id')->limit(min(self::GROUP, $room))->get() as $line) {
            $to = Subscriber::find($line->subscriber_id);
            if (! $to || $to->left_at) {
                $n->sends()->where('id', $line->id)->update(['status' => 'skipped']);      // left while it was being sent
                continue;
            }
            try {
                Mail::to($to->email)->send(new NewsletterMail($n, $to));
                $n->sends()->where('id', $line->id)->update(['status' => 'sent', 'sent_at' => now()]);
            } catch (\Throwable $e) {
                report($e);
                $n->sends()->where('id', $line->id)->update(['tries' => $line->tries + 1, 'status' => $line->tries >= 2 ? 'failed' : 'waiting']);
                // Two in a row: the mail server is the problem, not the address
                if ($wrong !== null) {
                    return 'The mail server is not accepting emails now: ' . mb_substr($e->getMessage(), 0, 200);
                }
                $wrong = $e;
                continue;
            }
            $wrong = null;
        }

        return null;
    }
}
