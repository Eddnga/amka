<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use App\Support\Media;
use Illuminate\Database\Eloquent\{Model, SoftDeletes};

class Product extends Model
{
    use HasSlug, SoftDeletes;

    protected $fillable = ['category_id', 'name', 'slug', 'summary', 'description', 'materials_care', 'price', 'old_price', 'photos', 'published', 'featured', 'made_to_order', 'low_stock', 'sort'];

    protected function casts(): array
    {
        return ['photos' => 'array', 'price' => 'float', 'old_price' => 'float', 'published' => 'boolean', 'featured' => 'boolean', 'made_to_order' => 'boolean'];
    }

    public function category() { return $this->belongsTo(Category::class); }
    public function variants() { return $this->hasMany(Variant::class)->chaperone()->orderBy('sort')->orderBy('id'); }
    public function recipe() { return $this->hasMany(RecipeLine::class); }

    public function scopeLive($q) { return $q->where('published', true); }

    public function photo(): ?string { return ($this->photos[0] ?? null) ? Media::url($this->photos[0]) : null; }
    public function stock(): float { return (float) $this->variants->sum('stock'); }
    public function isLow(): bool { return $this->stock() <= $this->low_stock; }
    public function buyable(): bool { return $this->made_to_order || $this->variants->contains(fn ($v) => $v->stock >= 1); }

    /** "KSh 1,500" or "From KSh 1,200" when sizes have different prices */
    public function priceLabel(): string
    {
        $prices = $this->variants->map(fn ($v) => (float) ($v->price ?? $this->price))->unique();

        return ($prices->count() > 1 ? 'From ' : '') . money($prices->min() ?? $this->price);
    }
}
