<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HubPayment extends Model
{
    protected $fillable = ['number', 'designer_id', 'amount', 'method', 'reference', 'cancelled_at', 'user_id'];
    protected function casts(): array { return ['amount' => 'float', 'cancelled_at' => 'datetime']; }

    public function designer() { return $this->belongsTo(Designer::class); }
    public function user() { return $this->belongsTo(User::class); }
}
