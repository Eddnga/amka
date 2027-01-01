<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/** A fashion designer who works at the hub */
class Designer extends Model
{
    protected $fillable = ['name', 'phone', 'email', 'craft', 'notes', 'active'];
    protected $attributes = ['active' => true];
    protected function casts(): array { return ['active' => 'boolean', 'owes' => 'float']; }

    public function stays() { return $this->hasMany(HubStay::class); }
    public function visits() { return $this->hasMany(HubVisit::class); }
    public function charges() { return $this->hasMany(HubCharge::class); }
    public function payments() { return $this->hasMany(HubPayment::class); }
    public function goods() { return $this->hasMany(HubGood::class); }

    /** Adds ->owes: what they still have to pay. Below 0 means they paid ahead. */
    public function scopeWithOwes($q)
    {
        return $q->select('designers.*')->selectSub(DB::table('hub_charges')->selectRaw('coalesce(sum(amount), 0)')->whereColumn('designer_id', 'designers.id')->whereNull('cancelled_at'), 'charged')
            ->selectSub(DB::table('hub_payments')->selectRaw('coalesce(sum(amount), 0)')->whereColumn('designer_id', 'designers.id')->whereNull('cancelled_at'), 'settled');
    }

    public function owes(): float
    {
        return round(array_key_exists('charged', $this->attributes) ? $this->charged - $this->settled
            : $this->charges()->whereNull('cancelled_at')->sum('amount') - $this->payments()->whereNull('cancelled_at')->sum('amount'), 2);
    }

    /** The month or year that covers a day (needs stays loaded) */
    public function stayOn($day): ?HubStay
    {
        $d = \Illuminate\Support\Carbon::parse($day)->startOfDay();

        return $this->stays->first(fn ($s) => ! $s->cancelled_at && $s->starts_on->lte($d) && $s->ends_on->gte($d));
    }

    public function lastStay(): ?HubStay { return $this->stays->whereNull('cancelled_at')->sortByDesc('ends_on')->first(); }
}
