<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Inventory;
use App\Models\{Batch, Designer, HubPayment, HubVisit, InventoryItem, InventoryRequest, Material, Order, Payment, Product};

class DashboardController extends Controller
{
    public function __invoke()
    {
        $u = auth()->user();
        $sells = $u->can_do('cashier');
        $makes = $u->can_do('production');
        $sold = fn () => Order::where('status', '!=', 'cancelled')->where('status', '!=', 'new');

        return view('admin.home', [
            'needsWords' => $u->can_do('editor') ? Product::orderBy('name')->get()->filter(fn ($p) => ! $p->photo() || ! $p->description)->take(10) : collect(),
            'stores' => $stores = Inventory::runsStore($u),
            'asks' => $stores ? InventoryRequest::with('item', 'user')->where('status', 'waiting')->oldest('id')->take(6)->get() : collect(),
            'late' => $stores ? Inventory::out()->where('late', true)->take(6) : collect(),
            'lowItems' => $stores ? InventoryItem::low()->orderBy('name')->get() : collect(),
            'sells' => $sells, 'makes' => $makes,
            'today' => $sells ? $sold()->where('created_at', '>=', today())->sum('total') : 0,
            'todayCount' => $sells ? $sold()->where('created_at', '>=', today())->count() : 0,
            'month' => $sells ? $sold()->where('created_at', '>=', now()->startOfMonth())->sum('total') : 0,
            'days' => $sells ? $this->days($sold()) : collect(),
            'owed' => $sells ? Order::whereIn('status', ['confirmed', 'ready', 'done'])->whereColumn('paid', '<', 'total')->get()->sum(fn ($o) => $o->balance()) : 0,
            'received' => $sells ? Payment::where('created_at', '>=', today())->get()->toBase()->concat(HubPayment::whereNull('cancelled_at')->where('created_at', '>=', today())->get())->groupBy('method')->map->sum('amount') : collect(),
            'hubHere' => $sells || $makes || $stores ? HubVisit::with('designer')->whereDate('day', today())->whereNull('out_at')->get() : collect(),
            'hubCare' => $sells ? Designer::withOwes()->with('stays')->where('active', true)->orderBy('name')->get()->filter(fn ($d) => $d->owes() > 0 || $d->lastStay()?->ends_on->between(today(), today()->addDays(7)))->take(8) : collect(),
            'waiting' => $sells ? Order::with('items')->whereIn('status', ['new', 'confirmed', 'ready'])->oldest()->take(8)->get() : collect(),
            'newCount' => $sells ? Order::where('status', 'new')->count() : 0,
            'batches' => $makes ? Batch::with('variant.product')->whereIn('status', ['planned', 'active'])->orderByRaw('due_on is null')->orderBy('due_on')->take(8)->get() : collect(),
            'lowMaterials' => $makes || $u->can_do('store') ? Material::whereColumn('stock', '<=', 'low_stock')->orderBy('name')->get() : collect(),
            'lowProducts' => $makes ? Product::with('variants')->orderBy('name')->get()->filter->isLow()->take(10) : collect(),
        ]);
    }

    /** Sales for each of the last 14 days: ["2 Jan" => 5300, ...], with a 0 for quiet days */
    private function days($orders)
    {
        $sums = $orders->where('created_at', '>=', today()->subDays(13))->get(['created_at', 'total'])->groupBy(fn ($o) => $o->created_at->format('j M'))->map->sum('total');

        return collect(range(13, 0))->mapWithKeys(fn ($i) => [$d = today()->subDays($i)->format('j M') => $sums[$d] ?? 0]);
    }
}
