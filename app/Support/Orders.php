<?php

namespace App\Support;

use App\Models\{Order, Variant};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Online orders and counter sales are both Orders; they only start differently. */
class Orders
{
    /** @param array<int,int> $lines variant id => quantity. Prices always come from the database. */
    public static function place(array $lines, array $data): Order
    {
        return DB::transaction(function () use ($lines, $data) {
            $variants = Variant::with('product')->findMany(array_keys($lines));
            if ($variants->count() !== count($lines) || $variants->contains(fn ($v) => $v->product->trashed())) {
                throw ValidationException::withMessages(['items' => 'Something in this order is no longer sold. Please check it again.']);
            }
            $subtotal = $variants->sum(fn ($v) => $v->amount() * $lines[$v->id]);
            $discount = min($subtotal, (float) ($data['discount'] ?? 0));
            $fee = (float) ($data['delivery_fee'] ?? 0);

            $order = Order::create(array_merge($data, [
                'number' => 'tmp' . bin2hex(random_bytes(6)), 'token' => $data['token'] ?? bin2hex(random_bytes(20)),
                'subtotal' => $subtotal, 'discount' => $discount, 'delivery_fee' => $fee, 'total' => $subtotal - $discount + $fee,
            ]));
            $order->update(['number' => 'AC-' . (1000 + $order->id)]);
            foreach ($variants as $v) {
                $order->items()->create(['variant_id' => $v->id, 'name' => $v->label(), 'qty' => $lines[$v->id], 'price' => $v->amount()]);
            }

            return $order;
        }, 10);
    }

    /** A counter sale: stock out, money in, done, all or nothing */
    public static function sell(array $lines, array $data, string $method, ?string $reference, ?float $cashReceived): Order
    {
        return DB::transaction(function () use ($lines, $data, $method, $reference, $cashReceived) {
            Stock::lock(Variant::class, array_keys($lines));
            $order = self::place($lines, $data + ['channel' => 'pos', 'status' => 'done', 'user_id' => auth()->id(), 'closed_at' => now()]);
            if ($method === 'cash' && $cashReceived !== null && $cashReceived < $order->total) {
                throw ValidationException::withMessages(['cash' => 'The cash received is less than the total of ' . money($order->total) . '.']);
            }
            self::takeStock($order);
            $order->update(['cash_received' => $method === 'cash' ? $cashReceived : null]);
            if ($order->total > 0) {
                self::pay($order, $method, $order->total, $reference);
            }

            return $order;
        }, 10);
    }

    public static function takeStock(Order $order): void
    {
        if ($order->stock_taken) {
            return;
        }
        DB::transaction(function () use ($order) {
            Stock::lock(Variant::class, $order->items()->pluck('variant_id')->all());
            $items = $order->items()->with('variant.product')->get();
            Stock::require($items->map(fn ($i) => [$i->variant, $i->qty]));
            $total = 0;
            foreach ($items as $item) {
                $item->update(['cost' => $cost = Stock::take($item->variant, $item->qty, 'sold', $order)]);
                $total += $cost;
            }
            $order->update(['stock_taken' => true, 'cost' => $total]);
        }, 10);
    }

    /** What an open order is still waiting for: [[variant, missing], ...] */
    public static function missing(Order $order): array
    {
        if ($order->stock_taken || ! $order->isOpen()) {
            return [];
        }

        return $order->items->map(fn ($i) => [$i->variant, $i->qty - (int) floor(max(0, $i->variant->stock))])->filter(fn ($m) => $m[1] > 0)->values()->all();
    }

    public static function setStatus(Order $order, string $status): void
    {
        $order->refresh();
        if (! $order->isOpen()) {
            throw ValidationException::withMessages(['status' => 'This order is already closed.']);
        }
        DB::transaction(function () use ($order, $status) {
            if ($status === 'confirmed') {
                // Reserve the pieces now if they are there. If not, the order waits for production.
                try {
                    self::takeStock($order);
                } catch (StockShort) {
                }
            } elseif (in_array($status, ['ready', 'done'], true)) {
                self::takeStock($order);
            }
            $order->update(['status' => $status, 'closed_at' => $status === 'done' ? now() : null]);
        }, 10);
    }

    public static function cancel(Order $order, ?string $why): void
    {
        $order->refresh();
        if ($order->status === 'cancelled') {
            return;
        }
        DB::transaction(function () use ($order, $why) {
            if ($order->stock_taken) {
                Stock::putBack($order, 'returned');
            }
            // Money already received is written back as given back, by the way it came in
            foreach ($order->payments()->get()->groupBy('method') as $method => $rows) {
                if (($sum = $rows->sum('amount')) > 0) {
                    self::pay($order, $method, -$sum, 'Cancelled');
                }
            }
            $order->update(['status' => 'cancelled', 'stock_taken' => false, 'cost' => 0, 'closed_at' => now(), 'staff_note' => trim($order->staff_note . "\nCancelled: " . ($why ?: 'no reason given'))]);
        }, 10);
    }

    public static function pay(Order $order, string $method, float $amount, ?string $reference): void
    {
        $order->payments()->create(['method' => $method, 'amount' => $amount, 'reference' => $reference, 'user_id' => auth()->id()]);
        $order->update(['paid' => $order->payments()->sum('amount')]);
    }

    /** The message that opens in WhatsApp, ready to send */
    public static function message(Order $order): string
    {
        $lines = ["Hello " . Content::get('shop_name') . ", I would like to order:", ''];
        foreach ($order->items as $i) {
            $lines[] = "• {$i->qty} x {$i->name}: " . money($i->price * $i->qty);
        }
        array_push($lines, '', 'Total: ' . money($order->total) . ($order->delivery === 'delivery' ? ' (plus delivery)' : ''), '', "Order: {$order->number}", "Name: {$order->customer}", "Phone: {$order->phone}",
            $order->delivery === 'delivery' ? "Deliver to: {$order->address}" : 'I will pick it up.');
        if ($order->note) {
            $lines[] = "Note: {$order->note}";
        }

        return implode("\n", $lines);
    }
}
