<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    public const STATUS = ['new' => 'New', 'confirmed' => 'Confirmed', 'ready' => 'Ready', 'done' => 'Completed', 'cancelled' => 'Cancelled'];

    protected $fillable = ['number', 'token', 'channel', 'via', 'status', 'customer', 'phone', 'email', 'delivery', 'address', 'note', 'staff_note', 'subtotal', 'discount', 'delivery_fee', 'total', 'paid', 'cash_received', 'cost', 'stock_taken', 'user_id', 'closed_at'];

    protected function casts(): array
    {
        return ['subtotal' => 'float', 'discount' => 'float', 'delivery_fee' => 'float', 'total' => 'float', 'paid' => 'float', 'cash_received' => 'float', 'cost' => 'float', 'stock_taken' => 'boolean', 'closed_at' => 'datetime'];
    }

    public function items() { return $this->hasMany(OrderItem::class); }
    public function payments() { return $this->hasMany(Payment::class); }
    public function user() { return $this->belongsTo(User::class); }
    public function batches() { return $this->hasMany(Batch::class); }
    public function movements() { return $this->morphMany(Movement::class, 'ref'); }

    public function balance(): float { return round($this->total - $this->paid, 2); }
    public function isOpen(): bool { return in_array($this->status, ['new', 'confirmed', 'ready'], true); }
    public function payLabel(): string { return $this->balance() <= 0 ? 'Paid' : ($this->paid > 0 ? 'Part paid' : 'Not paid'); }
}
