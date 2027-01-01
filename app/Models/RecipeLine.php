<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RecipeLine extends Model
{
    public $timestamps = false;
    protected $fillable = ['product_id', 'material_id', 'qty'];
    protected function casts(): array { return ['qty' => 'float']; }

    public function material() { return $this->belongsTo(Material::class)->withTrashed(); }
}
