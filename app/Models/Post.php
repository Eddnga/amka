<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use App\Support\{Html, Media};
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** A blog post */
class Post extends Model
{
    use HasSlug;

    protected $fillable = ['title', 'intro', 'body', 'photo', 'byline', 'live', 'goes_live_at', 'user_id'];
    protected function casts(): array { return ['live' => 'boolean', 'goes_live_at' => 'datetime']; }

    public function user() { return $this->belongsTo(User::class); }

    /** What visitors can read now */
    public function scopeLive($q) { return $q->where('live', true)->where('goes_live_at', '<=', now()); }

    public function isLive(): bool { return $this->live && $this->goes_live_at?->lte(now()); }
    public function state(): string { return ! $this->live ? 'Draft' : ($this->isLive() ? 'On the site' : 'Waiting for its date'); }

    public function html(): string { return Html::show($this->body); }
    public function summary(int $max = 160): string { return Str::limit($this->intro ?: Html::text($this->body), $max); }
    public function minutes(): int { return max(1, (int) round(str_word_count(Html::text($this->body)) / 200)); }

    /** The main photo, or the first picture in the post */
    public function photoPath(): ?string { return $this->photo ?: (Html::photos($this->body)[0] ?? null); }
    public function photoUrl(): ?string { return $this->photoPath() ? Media::url($this->photoPath()) : null; }
}
