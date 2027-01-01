<?php

namespace App\Support;

use App\Models\{Lot, Material, Movement, Variant};
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * The only place stock changes. Materials and products work the same way: stock comes in as a lot and
 * goes out oldest lot first, and every change is written down as a movement (who, why, for which
 * batch or order). That record is what the Trace page reads.
 */
class Stock
{
    public static function add(Material|Variant $item, float $qty, float $unitCost, string $reason, ?Model $ref = null, array $lot = [], ?string $note = null): Lot
    {
        return DB::transaction(function () use ($item, $qty, $unitCost, $reason, $ref, $lot, $note) {
            $row = new Lot(['qty' => $qty, 'remaining' => $qty, 'unit_cost' => $unitCost] + $lot + ['received_on' => today()]);
            $row->item()->associate($item);
            $row->save();
            self::move($row, $item, $qty, $reason, $ref, $note);

            return $row;
        }, 10);
    }

    /** Take stock out, oldest lot first. Returns what it cost. */
    public static function take(Material|Variant $item, float $qty, string $reason, ?Model $ref = null, ?string $note = null): float
    {
        return DB::transaction(function () use ($item, $qty, $reason, $ref, $note) {
            $left = round($qty, 3);
            $cost = 0.0;
            $lots = Lot::whereMorphedTo('item', $item)->where('remaining', '>', 0)->orderBy('received_on')->orderBy('id')->lockForUpdate()->get();
            if (round($lots->sum('remaining'), 3) < $left) {
                throw new StockShort([[$item->label(), $left, (float) $lots->sum('remaining'), $item->unitName()]]);
            }
            foreach ($lots as $lot) {
                if ($left <= 0) {
                    break;
                }
                $n = min($left, $lot->remaining);
                // The condition stops two people taking the same pieces at the same moment
                if (! Lot::whereKey($lot->id)->where('remaining', '>=', $n)->update(['remaining' => DB::raw('remaining - ' . $n)])) {
                    throw new StockShort([[$item->label(), $qty, 0, $item->unitName()]]);
                }
                self::move($lot, $item, -$n, $reason, $ref, $note);
                $cost += $n * $lot->unit_cost;
                $left = round($left - $n, 3);
            }

            return round($cost, 2);
        }, 10);
    }

    /** Put back what a batch or order took, into the lots it came from. Returns the value put back. */
    public static function putBack(Model $ref, string $reason, ?Model $onlyItem = null, ?float $qty = null): float
    {
        return DB::transaction(function () use ($ref, $reason, $onlyItem, $qty) {
            $value = 0.0;
            $net = Movement::whereMorphedTo('ref', $ref)->whereIn('reason', ['used', 'unused', 'sold', 'returned', 'designer', 'designer_back'])
                ->when($onlyItem, fn ($q) => $q->whereMorphedTo('item', $onlyItem))
                ->with(['lot', 'item'])->orderByDesc('id')->get()->groupBy('lot_id');
            $left = $qty ?? INF;
            foreach ($net as $rows) {
                $n = min($left, round(-$rows->sum('qty'), 3));
                if ($n <= 0) {
                    continue;
                }
                $lot = $rows->first()->lot;
                Lot::whereKey($lot->id)->update(['remaining' => DB::raw('remaining + ' . $n)]);
                self::move($lot, $rows->first()->item, $n, $reason, $ref);
                $value += $n * $lot->unit_cost;
                $left -= $n;
            }
            if ($qty !== null && $left > 0.0001) {
                throw new StockShort([[$onlyItem->label(), $qty, $qty - $left, $onlyItem->unitName() . ' used so far']]);
            }

            return round($value, 2);
        }, 10);
    }

    /** Make others wait their turn for these items, always in the same order so two people can't block each other */
    public static function lock(string $model, array $ids): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::table('lots')->where('id', 0)->update(['qty' => 0]);    // changes nothing, but queues this sale behind the one being saved
        }
        $model::withTrashed()->whereKey($ids)->orderBy('id')->lockForUpdate()->pluck('id');
    }

    /** Check a list before touching anything, so the person sees everything that is short at once */
    public static function require(iterable $needs): void
    {
        $short = [];
        foreach ($needs as [$item, $qty]) {
            $have = (float) $item->newQueryWithoutScopes()->whereKey($item->getKey())->value('stock');
            if (round($have, 3) < round($qty, 3)) {
                $short[] = [$item->label(), (float) $qty, $have, $item->unitName()];
            }
        }
        if ($short) {
            throw new StockShort($short);
        }
    }

    private static function move(Lot $lot, Model $item, float $qty, string $reason, ?Model $ref, ?string $note = null): void
    {
        Movement::create([
            'item_type' => $item->getMorphClass(), 'item_id' => $item->getKey(), 'lot_id' => $lot->id,
            'qty' => $qty, 'unit_cost' => $lot->unit_cost, 'reason' => $reason,
            'ref_type' => $ref?->getMorphClass(), 'ref_id' => $ref?->getKey(), 'note' => $note, 'user_id' => auth()->id(),
        ]);
        $item->newQueryWithoutScopes()->whereKey($item->getKey())->update(['stock' => Lot::whereMorphedTo('item', $item)->sum('remaining')]);
        $item->setAttribute('stock', (float) $item->newQueryWithoutScopes()->whereKey($item->getKey())->value('stock'))->syncOriginalAttribute('stock');
    }
}
