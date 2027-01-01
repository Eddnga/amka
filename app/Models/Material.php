<?php

namespace App\Models;

use Illuminate\Database\Eloquent\{Model, SoftDeletes};

class Material extends Model
{
    use SoftDeletes;

    public const UNITS = ['metres', 'pieces', 'kg', 'grams', 'litres', 'ml', 'rolls', 'sq ft', 'packets'];

    protected $fillable = ['name', 'unit', 'low_stock'];
    protected $attributes = ['stock' => 0];

    protected function casts(): array { return ['stock' => 'float', 'low_stock' => 'float']; }

    public function lots() { return $this->morphMany(Lot::class, 'item'); }

    public function label(): string { return $this->name; }
    public function unitName(): string { return $this->unit; }
    public function isLow(): bool { return $this->stock <= $this->low_stock; }
}
