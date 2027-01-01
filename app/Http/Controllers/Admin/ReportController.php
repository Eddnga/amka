<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Batch, HubCharge, HubPayment, Lot, Order, OrderItem, Payment};
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        [$from, $to] = $this->range($request);
        $orders = $this->sales($from, $to)->get();
        $items = OrderItem::whereHas('order', fn ($q) => $q->whereIn('status', ['confirmed', 'ready', 'done'])->whereBetween('created_at', [$from, $to]))->get();
        $days = $from->diffInDays($to) > 62 ? 'Y-m' : 'Y-m-d';
        $batches = Batch::where('status', 'done')->whereBetween('finished_at', [$from, $to])->get();

        $hub = HubCharge::whereNull('cancelled_at')->whereBetween('charged_on', [$from, $to])->get();
        $hubPaid = HubPayment::whereNull('cancelled_at')->whereBetween('created_at', [$from, $to])->get();

        return view('admin.reports', [
            'hub' => ['fees' => $hub->whereIn('kind', ['day', 'stay'])->sum('amount'), 'material' => $hub->where('kind', 'material')->sum('amount'), 'cost' => $hub->sum('cost'), 'other' => $hub->where('kind', 'other')->sum('amount'), 'paid' => $hubPaid->sum('amount')],
            'from' => $from, 'to' => $to,
            'total' => $orders->sum('total'), 'count' => $orders->count(),
            // Profit counts only orders whose goods have left stock, because only those have a known cost
            'profit' => $orders->where('stock_taken', true)->sum(fn ($o) => $o->total - $o->delivery_fee - $o->cost),
            'channels' => $orders->groupBy('channel')->map->sum('total'),
            'series' => $orders->sortBy('created_at')->groupBy(fn ($o) => $o->created_at->format($days))->map->sum('total'),
            'products' => $items->groupBy('name')->map(fn ($r) => ['qty' => $r->sum('qty'), 'sales' => $r->sum(fn ($i) => $i->qty * $i->price), 'cost' => $r->sum('cost')])->sortByDesc('sales')->take(20),
            'payments' => Payment::whereBetween('created_at', [$from, $to])->get()->toBase()->concat($hubPaid)->groupBy('method')->map->sum('amount'),
            'cashiers' => $orders->where('channel', 'pos')->load('user')->groupBy(fn ($o) => $o->user?->name ?? 'Unknown')->map(fn ($r) => ['count' => $r->count(), 'total' => $r->sum('total')]),
            'made' => $batches->sum('good'), 'rejected' => $batches->sum('rejected'), 'productionCost' => $batches->sum(fn ($b) => $b->totalCost()),
            'stockValue' => Lot::where('remaining', '>', 0)->selectRaw('item_type, sum(remaining * unit_cost) as value')->groupBy('item_type')->pluck('value', 'item_type'),
        ]);
    }

    public function csv(Request $request)
    {
        [$from, $to] = $this->range($request);

        return response()->streamDownload(function () use ($from, $to) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");     // so Excel reads names with accents correctly
            fputcsv($out, ['Order', 'Date', 'Channel', 'Status', 'Customer', 'Phone', 'Items', 'Subtotal', 'Discount', 'Delivery', 'Total', 'Paid', 'Cost of goods'], escape: '');
            // A customer name starting with = + - @ must not run as a formula in Excel
            $safe = fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : $v;
            foreach ($this->sales($from, $to)->with('items')->orderBy('id')->lazy() as $o) {
                fputcsv($out, [$o->number, $o->created_at->format('Y-m-d H:i'), $o->channel, $o->status, $safe($o->customer), $safe($o->phone), $o->items->map(fn ($i) => "{$i->qty} x {$i->name}")->implode('; '), $o->subtotal, $o->discount, $o->delivery_fee, $o->total, $o->paid, $o->cost], escape: '');
            }
        }, 'amka-sales-' . $from->format('Ymd') . '-' . $to->format('Ymd') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function sales(Carbon $from, Carbon $to)
    {
        return Order::whereIn('status', ['confirmed', 'ready', 'done'])->whereBetween('created_at', [$from, $to]);
    }

    private function range(Request $request): array
    {
        $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date']]);
        $from = $request->date('from') ?? now()->startOfMonth();
        $to = $request->date('to') ?? now();

        return $from->lte($to) ? [$from->startOfDay(), $to->endOfDay()] : [$to->startOfDay(), $from->endOfDay()];
    }
}
