<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Someone who asked for the newsletter */
class Subscriber extends Model
{
    protected $fillable = ['email', 'source', 'left_at'];
    protected function casts(): array { return ['left_at' => 'datetime']; }

    protected static function booted(): void
    {
        static::creating(fn (self $s) => $s->token ??= Str::random(40));
    }

    public function scopeActive($q) { return $q->whereNull('left_at'); }

    /** Signing up again after leaving works; signing up twice changes nothing */
    public static function join(string $email, string $source): self
    {
        $s = self::firstOrCreate(['email' => mb_strtolower(trim($email))], ['source' => $source]);
        if ($s->left_at) {
            $s->update(['left_at' => null, 'source' => $source]);
        }

        return $s;
    }
}
