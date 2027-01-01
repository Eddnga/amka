<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Batch, Lot, Movement, Order, Variant};
use Illuminate\Http\Request;

/**
 * From a sale back to the raw material, or from a delivery forward to who bought what was made from it.
 * Type an order number (AC-1001), a batch code (B-0001), or a delivery/invoice reference.
 */
class TraceController extends Controller
{
    public function __invoke(Request $request)
    {
        $q = trim((string) $request->q);
        $batches = Batch::findMany([]);
        $found = null;
        $direct = collect();    // things sold that did not come from a batch (counted in)

        if ($q !== '') {
            if ($order = Order::where('number', $q)->orWhere('number', 'AC-' . $q)->first()) {
                $found = "Order {$order->number}";
                $lots = $order->movements()->where('reason', 'sold')->with(['lot', 'item' => fn ($q) => $q->morphWith([Variant::class => ['product']])])->get();
                $batches = Batch::findMany($lots->pluck('lot.batch_id')->filter()->unique());
                $direct = $lots->filter(fn ($m) => ! $m->lot->batch_id);
            } elseif ($batch = Batch::where('code', $q)->orWhere('code', sprintf('B-%04d', (int) $q))->first()) {
                $found = "Batch {$batch->code}";
                $batches = Batch::whereKey($batch->id)->get();
            } elseif (($lots = Lot::where('item_type', 'material')->where(fn ($w) => $w->where('reference', $q)->orWhereHas('delivery', fn ($d) => $d->where('number', $q)->orWhereHas('papers', fn ($p) => $p->where('number', $q))))->pluck('id'))->isNotEmpty()) {
                $found = "Delivery {$q}";
                $batches = Batch::findMany(Movement::whereIn('lot_id', $lots)->where('ref_type', 'batch')->pluck('ref_id')->unique());
            }
        }

        $trails = $batches->load('variant.product', 'events.user', 'lot')->map(fn ($b) => [
            'batch' => $b,
            'materials' => $b->movements()->where('item_type', 'material')->with('item', 'lot.supplier', 'lot.delivery')->get()->groupBy('lot_id')
                ->map(fn ($r) => ['name' => $r->first()->item->name, 'unit' => $r->first()->item->unit, 'qty' => -$r->sum('qty'), 'lot' => $r->first()->lot])->filter(fn ($m) => $m['qty'] > 0),
            'orders' => $b->lot ? Movement::where('lot_id', $b->lot->id)->where('ref_type', 'order')->with('ref')->get()->groupBy('ref_id')
                ->map(fn ($r) => ['order' => $r->first()->ref, 'qty' => -$r->sum('qty')])->filter(fn ($s) => $s['qty'] > 0) : collect(),
        ]);

        return view('admin.trace', compact('q', 'found', 'trails', 'direct'));
    }
}
