<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** The designer's own material, kept at the hub */
class HubGood extends Model
{
    public const REASONS = ['brought' => 'Brought in', 'used' => 'Used', 'home' => 'Taken home'];

    protected $fillable = ['designer_id', 'name', 'unit', 'qty'];
    protected $attributes = ['qty' => 0];
    protected function casts(): array { return ['qty' => 'float']; }

    public function designer() { return $this->belongsTo(Designer::class); }
    public function moves() { return $this->hasMany(HubGoodMove::class, 'good_id'); }
}
