<?php

namespace App\Models;

use Illuminate\Database\Eloquent\{Model, SoftDeletes};

/** One size/colour of a product: the thing that is counted, made and sold */
class Variant extends Model
{
    use SoftDeletes;

    protected $fillable = ['product_id', 'name', 'sku', 'price', 'sort'];
    protected $attributes = ['stock' => 0];

    protected function casts(): array { return ['stock' => 'float', 'price' => 'float']; }

    public function product() { return $this->belongsTo(Product::class)->withTrashed(); }
    public function lots() { return $this->morphMany(Lot::class, 'item'); }

    public function amount(): float { return (float) ($this->price ?? $this->product->price); }
    public function label(): string { return $this->product->name . ($this->name === 'Standard' ? '' : ' · ' . $this->name); }
    public function unitName(): string { return 'pcs'; }
}
