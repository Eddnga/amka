<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    public $timestamps = false;
    protected $fillable = ['variant_id', 'name', 'qty', 'price', 'cost'];
    protected function casts(): array { return ['price' => 'float', 'cost' => 'float']; }

    public function variant() { return $this->belongsTo(Variant::class)->withTrashed(); }
    public function order() { return $this->belongsTo(Order::class); }
}
