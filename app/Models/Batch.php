<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One production run: so many pieces of one product, from raw material to finished stock */
class Batch extends Model
{
    public const STATUS = ['planned' => 'Planned', 'active' => 'In production', 'done' => 'Finished', 'cancelled' => 'Cancelled'];

    protected $fillable = ['code', 'variant_id', 'order_id', 'planned', 'good', 'rejected', 'status', 'stage', 'team', 'due_on', 'material_cost', 'labour_cost', 'other_cost', 'note', 'started_at', 'finished_at'];
    protected $attributes = ['status' => 'planned'];

    protected function casts(): array
    {
        return ['due_on' => 'date', 'started_at' => 'datetime', 'finished_at' => 'datetime', 'material_cost' => 'float', 'labour_cost' => 'float', 'other_cost' => 'float'];
    }

    public function variant() { return $this->belongsTo(Variant::class)->withTrashed(); }
    public function order() { return $this->belongsTo(Order::class); }
    public function events() { return $this->hasMany(BatchEvent::class)->latest('id'); }
    public function lot() { return $this->hasOne(Lot::class); }
    public function movements() { return $this->morphMany(Movement::class, 'ref'); }

    public function totalCost(): float { return $this->material_cost + $this->labour_cost + $this->other_cost; }
    public function unitCost(): float { return $this->good ? $this->totalCost() / $this->good : 0; }
    public function isOpen(): bool { return in_array($this->status, ['planned', 'active'], true); }
    public function isLate(): bool { return $this->isOpen() && $this->due_on?->endOfDay()->isPast(); }

    public function log(string $title, ?string $note = null): void
    {
        $this->events()->create(['title' => $title, 'note' => $note, 'user_id' => auth()->id()]);
    }
}
