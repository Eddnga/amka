<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Someone on the team asking the store for an item */
class InventoryRequest extends Model
{
    public const STATUS = ['waiting' => 'Waiting', 'issued' => 'Given', 'declined' => 'Declined', 'cancelled' => 'Cancelled'];

    protected $fillable = ['item_id', 'quantity', 'user_id', 'reason', 'needed_by', 'status', 'reply', 'handled_by', 'handled_at'];
    protected $attributes = ['status' => 'waiting'];
    protected function casts(): array { return ['quantity' => 'float', 'needed_by' => 'date', 'handled_at' => 'datetime']; }

    public function item() { return $this->belongsTo(InventoryItem::class, 'item_id'); }
    public function user() { return $this->belongsTo(User::class); }
}
