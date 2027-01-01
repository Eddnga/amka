<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventoryMovement extends Model
{
    public const TYPES = ['received' => 'Received', 'issued' => 'Taken by', 'returned' => 'Brought back by', 'count' => 'Count corrected'];

    protected $fillable = ['item_id', 'type', 'quantity', 'balance', 'slip_id', 'holder', 'due_back', 'reference', 'note', 'user_id', 'delivery_id', 'cost'];
    protected function casts(): array { return ['quantity' => 'float', 'balance' => 'float', 'cost' => 'float', 'due_back' => 'date']; }

    public function item() { return $this->belongsTo(InventoryItem::class, 'item_id'); }
    public function slip() { return $this->belongsTo(InventorySlip::class, 'slip_id'); }
    public function delivery() { return $this->belongsTo(Delivery::class); }
    public function user() { return $this->belongsTo(User::class); }
}
