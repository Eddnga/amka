<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HubStay extends Model
{
    protected $fillable = ['designer_id', 'name', 'period', 'price', 'starts_on', 'ends_on', 'cancelled_at'];
    protected function casts(): array { return ['price' => 'float', 'starts_on' => 'date', 'ends_on' => 'date', 'cancelled_at' => 'datetime']; }

    public function designer() { return $this->belongsTo(Designer::class); }

    public function state(): string
    {
        return match (true) {
            $this->cancelled_at !== null => 'Cancelled',
            $this->starts_on->isFuture() => 'Starts later',
            $this->ends_on->lt(today()) => 'Ended',
            default => 'Running',
        };
    }
}
