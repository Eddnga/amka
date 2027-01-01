<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Category, Order, Payment, Variant};
use App\Support\Orders;
use Illuminate\Http\Request;

class PosController extends Controller
{
    public function index()
    {
        return view('admin.pos', ['items' => $this->items(), 'categories' => Category::orderBy('sort')->orderBy('name')->get(['id', 'name'])]);
    }

    public function sell(Request $request)
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'regex:/^[a-f0-9]{40}$/'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.id' => ['required', 'integer', 'distinct'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:999'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'method' => ['required', 'in:' . implode(',', array_keys(Payment::METHODS))],
            'reference' => ['nullable', 'required_if:method,mpesa', 'string', 'max:60'],
            'cash' => ['nullable', 'required_if:method,cash', 'numeric', 'min:0'],
            'customer' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
        ], ['reference.required_if' => 'Enter the M-Pesa code.', 'cash.required_if' => 'Enter the cash received.', 'items.required' => 'Add something to the sale first.']);

        // The same sale sent twice (double tap, weak network) gives back the first receipt instead of selling again
        $order = Order::where('token', $data['token'])->first();
        $order ??= Orders::sell(collect($data['items'])->pluck('qty', 'id')->all(),
            ['token' => $data['token'], 'discount' => $data['discount'] ?? 0, 'customer' => $data['customer'] ?? null, 'phone' => $data['phone'] ?? null],
            $data['method'], $data['reference'] ?? null, isset($data['cash']) ? (float) $data['cash'] : null);

        return response()->json([
            'number' => $order->number, 'total' => $order->total,
            'change' => $order->cash_received !== null ? round($order->cash_received - $order->total, 2) : null,
            'receipt' => route('admin.orders.receipt', $order), 'items' => $this->items(),
        ]);
    }

    private function items()
    {
        return Variant::with('product')->whereHas('product', fn ($q) => $q->whereNull('deleted_at'))->get()
            ->sortBy(fn ($v) => [$v->product->name, $v->sort])->values()
            ->map(fn ($v) => ['id' => $v->id, 'name' => $v->label(), 'sku' => $v->sku, 'price' => $v->amount(), 'stock' => (int) floor($v->stock), 'photo' => $v->product->photo(), 'category' => $v->product->category_id]);
    }
}
