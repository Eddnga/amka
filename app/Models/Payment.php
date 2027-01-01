<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    public const METHODS = ['cash' => 'Cash', 'mpesa' => 'M-Pesa', 'card' => 'Card', 'bank' => 'Bank transfer'];

    protected $fillable = ['method', 'amount', 'reference', 'user_id'];
    protected function casts(): array { return ['amount' => 'float']; }

    public function order() { return $this->belongsTo(Order::class); }
}
