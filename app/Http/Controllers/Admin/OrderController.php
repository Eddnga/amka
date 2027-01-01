<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Order, Payment, Variant};
use App\Support\{Content, Orders};
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $tab = array_key_exists((string) $request->tab, Order::STATUS + ['all' => 1, 'pos' => 1]) ? $request->tab : 'open';
        $q = trim((string) $request->q);
        $orders = Order::withCount('items')->latest('id')
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('number', 'like', "%{$q}%")->orWhere('customer', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%")))
            ->when($q === '', fn ($w) => match ($tab) {
                'open' => $w->whereIn('status', ['new', 'confirmed', 'ready']),
                'pos' => $w->where('channel', 'pos'),
                'all' => $w,
                default => $w->where('status', $tab),
            })->paginate(30)->withQueryString();

        return view('admin.orders', ['orders' => $orders, 'tab' => $q === '' ? $tab : '', 'q' => $q, 'counts' => Order::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status')]);
    }

    public function show(Order $order)
    {
        $order->load(['items.variant.product', 'payments', 'user', 'batches', 'movements.lot.batch', 'movements.item' => fn ($q) => $q->morphWith([Variant::class => ['product']])]);
        $reply = "Hello {$order->customer}, this is " . Content::get('shop_name') . ". Thank you for order {$order->number}. ";

        return view('admin.order', [
            'order' => $order, 'missing' => Orders::missing($order),
            'whatsapp' => $order->phone ? Content::whatsappUrl($reply, $order->phone) : null,
        ]);
    }

    public function receipt(Order $order)
    {
        return view('admin.receipt', ['order' => $order->load('items', 'payments', 'user')]);
    }

    public function status(Request $request, Order $order)
    {
        $data = $request->validate(['status' => ['required', 'in:confirmed,ready,done']]);
        Orders::setStatus($order, $data['status']);
        $waits = $data['status'] === 'confirmed' && ! $order->fresh()->stock_taken;

        return back()->with('status', $waits ? 'Confirmed. Some pieces still have to be made, see below.' : 'Order is now: ' . Order::STATUS[$data['status']] . '.');
    }

    public function details(Request $request, Order $order)
    {
        $data = $request->validate(['delivery_fee' => ['required', 'numeric', 'min:0', 'max:9999999'], 'discount' => ['required', 'numeric', 'min:0', 'max:' . $order->subtotal], 'address' => ['nullable', 'string', 'max:300'], 'staff_note' => ['nullable', 'string', 'max:1000']]);
        if (! $order->isOpen()) {
            $data = ['staff_note' => $data['staff_note'] ?? null];     // money on closed orders stays as it was
        } else {
            $data['total'] = $order->subtotal - $data['discount'] + $data['delivery_fee'];
        }
        $order->update($data);

        return back()->with('status', 'Saved.');
    }

    public function pay(Request $request, Order $order)
    {
        abort_if($order->status === 'cancelled', 422, 'This order is cancelled.');
        $data = $request->validate([
            'method' => ['required', 'in:' . implode(',', array_keys(Payment::METHODS))],
            'amount' => ['required', 'numeric', 'min:1', 'max:' . max(0, $order->balance())],
            'reference' => ['nullable', 'required_if:method,mpesa', 'string', 'max:60'],
        ], ['amount.max' => 'That is more than the balance of ' . money($order->balance()) . '.', 'reference.required_if' => 'Enter the M-Pesa code.']);
        Orders::pay($order, $data['method'], (float) $data['amount'], $data['reference'] ?? null);

        return back()->with('status', 'Payment of ' . money($data['amount']) . ' recorded.');
    }

    public function cancel(Request $request, Order $order)
    {
        Orders::cancel($order, $request->validate(['why' => ['nullable', 'string', 'max:300']])['why'] ?? null);

        return back()->with('status', 'Order cancelled. Any stock it held is back on the shelf.');
    }
}
