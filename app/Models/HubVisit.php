<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HubVisit extends Model
{
    protected $fillable = ['designer_id', 'day', 'in_at', 'out_at', 'user_id'];
    protected function casts(): array { return ['day' => 'date', 'in_at' => 'datetime', 'out_at' => 'datetime']; }

    public function designer() { return $this->belongsTo(Designer::class); }

    public function isHere(): bool { return ! $this->out_at && $this->day->isToday(); }
}
