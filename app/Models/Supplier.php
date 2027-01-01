<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    protected $fillable = ['name', 'phone', 'email', 'notes'];

    public function lots() { return $this->hasMany(Lot::class); }
}
