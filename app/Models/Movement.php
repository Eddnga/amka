<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Movement extends Model
{
    public const REASONS = [
        'received' => 'Delivery received', 'opening' => 'Counted in', 'used' => 'Used in production', 'unused' => 'Returned unused',
        'produced' => 'Finished batch', 'sold' => 'Sold', 'returned' => 'Order cancelled', 'damaged' => 'Damaged or lost', 'count' => 'Count correction', 'gift' => 'Gift or sample',
        'designer' => 'Used by a hub designer', 'designer_back' => 'Brought back by a designer',
    ];

    protected $fillable = ['item_type', 'item_id', 'lot_id', 'qty', 'unit_cost', 'reason', 'ref_type', 'ref_id', 'note', 'user_id'];
    protected function casts(): array { return ['qty' => 'float', 'unit_cost' => 'float']; }

    public function item() { return $this->morphTo()->withTrashed(); }
    public function ref() { return $this->morphTo(); }
    public function lot() { return $this->belongsTo(Lot::class); }
    public function user() { return $this->belongsTo(User::class); }
}
