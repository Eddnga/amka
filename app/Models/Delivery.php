<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Things received together from one supplier, with the papers that came with them */
class Delivery extends Model
{
    protected $fillable = ['number', 'supplier_id', 'received_on', 'note', 'user_id'];
    protected function casts(): array { return ['received_on' => 'date']; }

    public function supplier() { return $this->belongsTo(Supplier::class); }
    public function user() { return $this->belongsTo(User::class); }
    public function papers() { return $this->hasMany(Paper::class); }
    public function lots() { return $this->hasMany(Lot::class); }
    public function received() { return $this->hasMany(InventoryMovement::class); }

    /** Materials and store items together: [{name, amount, cost}] */
    public function things()
    {
        return $this->lots->toBase()->map(fn ($l) => ['name' => $l->item->name, 'amount' => qty($l->qty) . ' ' . $l->item->unit, 'cost' => $l->qty * $l->unit_cost, 'url' => route('admin.materials.show', $l->item_id)])
            ->concat($this->received->map(fn ($m) => ['name' => $m->item->name, 'amount' => $m->item->amount($m->quantity), 'cost' => $m->cost, 'url' => route('admin.inventory.item', $m->item_id)]));
    }
}
