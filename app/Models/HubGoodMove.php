<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HubGoodMove extends Model
{
    protected $fillable = ['good_id', 'reason', 'qty', 'left', 'note', 'user_id'];
    protected function casts(): array { return ['qty' => 'float', 'left' => 'float']; }

    public function good() { return $this->belongsTo(HubGood::class, 'good_id'); }
    public function user() { return $this->belongsTo(User::class); }
}
