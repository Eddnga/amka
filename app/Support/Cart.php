<?php

namespace App\Support;

use App\Models\Variant;

/** The visitor's basket, kept in their session: [variant id => quantity] */
class Cart
{
    public static function raw(): array { return session('cart', []); }
    public static function count(): int { return app()->runningInConsole() && ! app()->runningUnitTests() ? 0 : array_sum(self::raw()); }
    public static function clear(): void { session()->forget('cart'); }

    /** How many of this can be ordered online now */
    public static function limit(Variant $v): int
    {
        return $v->product->made_to_order ? 50 : min(50, (int) floor(max(0, $v->stock)));
    }

    /** Returns the quantity that is now in the basket */
    public static function set(Variant $v, int $qty): int
    {
        $cart = self::raw();
        $qty = max(0, min($qty, self::limit($v)));
        if ($qty) {
            $cart[$v->id] = $qty;
        } else {
            unset($cart[$v->id]);
        }
        session(['cart' => $cart]);

        return $qty;
    }

    /** What is in the basket, without things that were since hidden or sold out: [[variant, qty], ...] */
    public static function lines(): array
    {
        $out = [];
        $cart = self::raw();
        foreach (Variant::with('product')->findMany(array_keys($cart)) as $v) {
            $n = $v->product->published && ! $v->product->trashed() ? min($cart[$v->id], self::limit($v)) : 0;
            if ($n > 0) {
                $out[$v->id] = [$v, $n];
            }
        }
        $keep = array_map(fn ($l) => $l[1], $out);
        if ($keep != $cart) {
            session(['cart' => $keep]);
        }

        return array_values($out);
    }

    public static function total(array $lines): float
    {
        return array_sum(array_map(fn ($l) => $l[0]->amount() * $l[1], $lines));
    }
}
