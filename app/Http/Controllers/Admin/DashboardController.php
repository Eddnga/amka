<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Batch, Material, Order, Payment, Product};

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
            'sells' => $sells, 'makes' => $makes,
            'today' => $sells ? $sold()->where('created_at', '>=', today())->sum('total') : 0,
            'todayCount' => $sells ? $sold()->where('created_at', '>=', today())->count() : 0,
            'month' => $sells ? $sold()->where('created_at', '>=', now()->startOfMonth())->sum('total') : 0,
            'owed' => $sells ? Order::whereIn('status', ['confirmed', 'ready', 'done'])->whereColumn('paid', '<', 'total')->get()->sum(fn ($o) => $o->balance()) : 0,
            'received' => $sells ? Payment::where('created_at', '>=', today())->selectRaw('method, sum(amount) as total')->groupBy('method')->pluck('total', 'method') : collect(),
            'waiting' => $sells ? Order::with('items')->whereIn('status', ['new', 'confirmed', 'ready'])->oldest()->take(8)->get() : collect(),
            'newCount' => $sells ? Order::where('status', 'new')->count() : 0,
            'batches' => $makes ? Batch::with('variant.product')->whereIn('status', ['planned', 'active'])->orderByRaw('due_on is null')->orderBy('due_on')->take(8)->get() : collect(),
            'lowMaterials' => $makes ? Material::whereColumn('stock', '<=', 'low_stock')->orderBy('name')->get() : collect(),
            'lowProducts' => $makes ? Product::with('variants')->orderBy('name')->get()->filter->isLow()->take(10) : collect(),
        ]);
    }
}
