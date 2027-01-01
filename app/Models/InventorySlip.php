<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventorySlip extends Model
{
    protected $fillable = ['number', 'direction', 'person_id', 'name', 'phone', 'note', 'signature', 'user_id'];

    public function movements() { return $this->hasMany(InventoryMovement::class, 'slip_id'); }
    public function user() { return $this->belongsTo(User::class); }

    public function isOut(): bool { return $this->direction === 'out'; }
}
