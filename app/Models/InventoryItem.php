<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Something the store keeps: a tool, a machine, or supplies that get used up */
class InventoryItem extends Model
{
    protected $fillable = ['name', 'code', 'category', 'unit', 'low_level', 'unit_cost', 'returnable', 'location', 'notes', 'active'];
    protected $attributes = ['quantity' => 0, 'active' => true, 'returnable' => false, 'low_level' => 0, 'unit' => 'pcs'];

    protected function casts(): array
    {
        return ['quantity' => 'float', 'low_level' => 'float', 'unit_cost' => 'float', 'returnable' => 'boolean', 'active' => 'boolean'];
    }

    public function movements() { return $this->hasMany(InventoryMovement::class, 'item_id'); }

    public function scopeLow($q) { return $q->where('active', true)->where('low_level', '>', 0)->whereColumn('quantity', '<=', 'low_level'); }

    public function isLow(): bool { return $this->low_level > 0 && $this->quantity <= $this->low_level; }
    public function amount(?float $n = null): string { return qty($n ?? $this->quantity) . ' ' . $this->unit; }
}
