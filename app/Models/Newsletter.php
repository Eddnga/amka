<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Newsletter extends Model
{
    public const STATUS = ['draft' => 'Draft', 'sending' => 'Being sent', 'sent' => 'Sent'];

    protected $fillable = ['subject', 'intro', 'body', 'photo', 'user_id'];
    protected $attributes = ['status' => 'draft'];
    protected function casts(): array { return ['started_at' => 'datetime', 'sent_at' => 'datetime']; }

    public function user() { return $this->belongsTo(User::class); }
    public function sends() { return DB::table('newsletter_sends')->where('newsletter_id', $this->id); }
    public function isDraft(): bool { return $this->status === 'draft'; }

    /** ['total' => 120, 'sent' => 80, 'failed' => 1, 'waiting' => 39] */
    public function counts(): array
    {
        $c = $this->sends()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        return ['total' => (int) $c->sum() - (int) ($c['skipped'] ?? 0), 'sent' => (int) ($c['sent'] ?? 0), 'failed' => (int) ($c['failed'] ?? 0), 'waiting' => (int) ($c['waiting'] ?? 0)];
    }
}
