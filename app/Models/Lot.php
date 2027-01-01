<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One delivery of a material, or one finished batch of a product */
class Lot extends Model
{
    protected $fillable = ['qty', 'remaining', 'unit_cost', 'batch_id', 'supplier_id', 'reference', 'received_on', 'delivery_id'];
    protected function casts(): array { return ['qty' => 'float', 'remaining' => 'float', 'unit_cost' => 'float', 'received_on' => 'date']; }

    public function item() { return $this->morphTo()->withTrashed(); }
    public function batch() { return $this->belongsTo(Batch::class); }
    public function delivery() { return $this->belongsTo(Delivery::class); }
    public function supplier() { return $this->belongsTo(Supplier::class); }
}
