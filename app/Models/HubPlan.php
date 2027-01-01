<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A price of the hub: so much for a day, a month or a year */
class HubPlan extends Model
{
    public const PERIODS = ['day' => 'Day', 'month' => 'Month', 'year' => 'Year'];

    protected $fillable = ['name', 'period', 'price', 'active'];
    protected $attributes = ['active' => true];
    protected function casts(): array { return ['price' => 'float', 'active' => 'boolean']; }

    public function label(): string { return $this->name . ', ' . money($this->price) . ' a ' . $this->period; }
}
