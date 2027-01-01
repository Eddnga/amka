<?php

namespace App\Support;

use App\Models\{Designer, HubCharge, HubGood, HubPayment, HubPlan, HubStay, HubVisit, Lot, Material};
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The designer hub. What a designer owes is always: charges - payments (cancelled ones left out).
 *
 *   Comes in      ─► a running month or year covers the day; if there is none, one day is charged (once a day)
 *   Month or year ─► charged when it is booked, never overlaps another, and days already charged inside it come off the bill
 *   Amka material ─► leaves Amka's stock through Stock, and is charged at a price
 *   Own material  ─► only counted, never charged and never mixed with Amka's stock
 */
class Hub
{
    /** @return array{visit:HubVisit, charge:?HubCharge} */
    public static function checkIn(Designer $d, ?HubPlan $plan): array
    {
        return self::for($d, function () use ($d, $plan) {
            if (! $d->active) {
                self::stop('designer', "{$d->name} is marked as no longer coming. Edit them first.");
            }
            if ($d->visits()->whereDate('day', today())->whereNull('out_at')->exists()) {
                self::stop('designer', "{$d->name} is already checked in.");
            }
            $charge = null;
            $paidFor = $d->load('stays')->stayOn(today()) || $d->charges()->where('kind', 'day')->whereDate('charged_on', today())->whereNull('cancelled_at')->exists();
            if (! $paidFor) {
                if (! $plan || $plan->period !== 'day' || ! $plan->active) {
                    self::stop('plan', HubPlan::where('period', 'day')->where('active', true)->exists() ? 'Choose the daily price.' : 'There is no daily price yet. An admin adds it under Designer hub, Prices.');
                }
                $charge = self::charge($d, 'day', "{$plan->name}, " . today()->format('j M Y'), $plan->price);
            }

            return ['visit' => $d->visits()->create(['day' => today(), 'in_at' => now(), 'user_id' => auth()->id()]), 'charge' => $charge];
        });
    }

    public static function book(Designer $d, HubPlan $plan, Carbon $from): HubStay
    {
        return self::for($d, function () use ($d, $plan, $from) {
            if (! in_array($plan->period, ['month', 'year'], true) || ! $plan->active) {
                self::stop('plan', 'Choose a monthly or yearly price.');
            }
            $from = $from->copy()->startOfDay();
            // 31 January for a month ends 27 or 28 February, never in March
            $to = ($plan->period === 'month' ? $from->copy()->addMonthNoOverflow() : $from->copy()->addYearNoOverflow())->subDay();
            if ($clash = $d->stays()->whereNull('cancelled_at')->whereDate('starts_on', '<=', $to)->whereDate('ends_on', '>=', $from)->orderBy('ends_on')->get()->last()) {
                self::stop('starts_on', "{$d->name} already has {$clash->name} until {$clash->ends_on->format('j M Y')}. Start the new one after that.");
            }
            $stay = $d->stays()->create(['name' => $plan->name, 'period' => $plan->period, 'price' => $plan->price, 'starts_on' => $from, 'ends_on' => $to]);
            self::charge($d, 'stay', "{$plan->name}, {$from->format('j M Y')} to {$to->format('j M Y')}", $plan->price, ['stay_id' => $stay->id]);
            // Days already charged inside this booking would be paid twice
            $d->charges()->where('kind', 'day')->whereNull('cancelled_at')->whereDate('charged_on', '>=', $from)->whereDate('charged_on', '<=', $to)->update(['cancelled_at' => now()]);

            return $stay;
        });
    }

    /** Amka's material for a designer. Without a price, the suggested one is used. */
    public static function giveMaterial(Designer $d, Material $m, float $qty, ?float $price): HubCharge
    {
        return self::for($d, function () use ($d, $m, $qty, $price) {
            Stock::lock(Material::class, [$m->id]);
            $price ??= self::suggested($m->id) ?? 0;
            $c = self::charge($d, 'material', $m->name, round($qty * $price, 2), ['material_id' => $m->id, 'qty' => $qty, 'unit_price' => $price]);
            $c->update(['cost' => Stock::take($m, $qty, 'designer', $c, $d->name)]);

            return $c;
        });
    }

    /** The designer hands back what was not used: it goes back into stock and off the bill */
    public static function materialBack(HubCharge $c, float $qty): void
    {
        self::for($c->designer, function () use ($c, $qty) {
            $c->refresh();
            if ($c->kind !== 'material' || $c->cancelled_at) {
                self::stop('qty', 'This was already taken off the bill.');
            }
            if (round($qty, 3) > round($c->qty, 3)) {
                self::stop('qty', "They only took " . qty($c->qty) . " {$c->material->unit}.");
            }
            Stock::lock(Material::class, [$c->material_id]);
            $value = Stock::putBack($c, 'designer_back', $c->material, $qty);
            $left = round($c->qty - $qty, 3);
            $c->update(['qty' => $left, 'amount' => round($left * $c->unit_price, 2), 'cost' => max(0, round($c->cost - $value, 2)), 'cancelled_at' => $left > 0 ? null : now()]);
        });
    }

    public static function pay(Designer $d, float $amount, string $method, ?string $reference): HubPayment
    {
        return self::for($d, function () use ($d, $amount, $method, $reference) {
            $p = $d->payments()->create(['number' => 'tmp' . bin2hex(random_bytes(8)), 'amount' => $amount, 'method' => $method, 'reference' => $reference, 'user_id' => auth()->id()]);
            $p->update(['number' => sprintf('HUB-%04d', $p->id)]);

            return $p;
        });
    }

    /** A mistake: the line stays visible but no longer counts */
    public static function cancelCharge(HubCharge $c): void
    {
        if ($c->kind === 'material') {
            self::materialBack($c, (float) $c->qty);

            return;
        }
        self::for($c->designer, function () use ($c) {
            $c->update(['cancelled_at' => $c->cancelled_at ?? now()]);
            if ($c->stay_id) {
                HubStay::whereKey($c->stay_id)->whereNull('cancelled_at')->update(['cancelled_at' => now()]);
            }
        });
    }

    /** The designer's own material: brought in, used or taken home */
    public static function good(HubGood $g, string $reason, float $qty, ?string $note = null): void
    {
        self::for($g->designer, function () use ($g, $reason, $qty, $note) {
            $g->refresh();
            $left = round($g->qty + ($reason === 'brought' ? $qty : -$qty), 3);
            if ($left < 0) {
                self::stop('qty', "Only " . qty($g->qty) . " {$g->unit} of {$g->name} left here.");
            }
            $g->update(['qty' => $left]);
            $g->moves()->create(['reason' => $reason, 'qty' => $reason === 'brought' ? $qty : -$qty, 'left' => $left, 'note' => $note, 'user_id' => auth()->id()]);
        });
    }

    public static function charge(Designer $d, string $kind, string $what, float $amount, array $more = []): HubCharge
    {
        return $d->charges()->create($more + ['kind' => $kind, 'what' => $what, 'amount' => $amount, 'charged_on' => today(), 'user_id' => auth()->id()]);
    }

    /** What the stock we have now cost, plus Amka's margin. One material, or all: [id => price] */
    public static function suggested(?int $id = null): array|float|null
    {
        $up = 1 + max(0, (float) Content::get('hub_margin')) / 100;
        $all = Lot::where('item_type', 'material')->where('remaining', '>', 0)->when($id, fn ($q) => $q->where('item_id', $id))
            ->selectRaw('item_id, sum(remaining * unit_cost) * 1.0 / sum(remaining) as cost')->groupBy('item_id')->pluck('cost', 'item_id')->map(fn ($c) => round($c * $up, 2));

        return $id ? $all->first() : $all->all();
    }

    /** One change at a time for each designer, so a double tap or two tills can't charge twice */
    private static function for(Designer $d, \Closure $do): mixed
    {
        return DB::transaction(function () use ($d, $do) {
            Designer::whereKey($d->id)->update(['updated_at' => now()]);

            return $do();
        }, 10);
    }

    private static function stop(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
