<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HubCharge extends Model
{
    protected $fillable = ['designer_id', 'kind', 'what', 'amount', 'charged_on', 'stay_id', 'material_id', 'qty', 'unit_price', 'cost', 'cancelled_at', 'user_id'];
    protected function casts(): array { return ['amount' => 'float', 'cost' => 'float', 'qty' => 'float', 'unit_price' => 'float', 'charged_on' => 'date', 'cancelled_at' => 'datetime']; }

    public function designer() { return $this->belongsTo(Designer::class); }
    public function material() { return $this->belongsTo(Material::class)->withTrashed(); }
    public function user() { return $this->belongsTo(User::class); }
}
