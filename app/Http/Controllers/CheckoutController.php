<?php

namespace App\Http\Controllers;

use App\Models\{Order, Variant};
use App\Notifications\OrderPlaced;
use App\Support\{Cart, Content, Orders, SafeMail};
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function basket()
    {
        $lines = Cart::lines();

        return view('site.basket', ['lines' => $lines, 'total' => Cart::total($lines)]);
    }

    public function add(Request $request)
    {
        $data = $request->validate(['variant' => ['required', 'integer'], 'qty' => ['required', 'integer', 'min:1', 'max:50']]);
        $variant = Variant::with('product')->findOrFail($data['variant']);
        abort_unless($variant->product->published && ! $variant->product->trashed(), 404);
        $want = (Cart::raw()[$variant->id] ?? 0) + $data['qty'];
        $got = Cart::set($variant, $want);

        $message = match (true) {
            $got === 0 => 'Sorry, that one has just sold out.',
            $got < $want => "Only {$got} available, so that is what is in your basket.",
            default => $variant->label() . ' is in your basket.',
        };

        return $request->expectsJson()
            ? response()->json(['message' => $message, 'count' => Cart::count(), 'added' => $got > 0])
            : redirect()->route('basket')->with('status', $message);
    }

    public function update(Request $request)
    {
        $data = $request->validate(['variant' => ['required', 'integer'], 'qty' => ['required', 'integer', 'min:0', 'max:50']]);
        Cart::set(Variant::with('product')->findOrFail($data['variant']), $data['qty']);

        return redirect()->route('basket');
    }

    public function place(Request $request)
    {
        if ($request->filled('website')) {
            return redirect()->route('home');     // a hidden field only bots fill in
        }
        $data = $request->validate([
            'customer' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:40', 'regex:/^[+\d][\d\s()-]{7,}$/'],
            'email' => ['nullable', 'required_if:via,email', 'email', 'max:160'],
            'delivery' => ['required', 'in:pickup,delivery'],
            'address' => ['nullable', 'required_if:delivery,delivery', 'string', 'max:300'],
            'note' => ['nullable', 'string', 'max:1000'],
            'via' => ['required', 'in:whatsapp,email'],
        ], [
            'phone.regex' => 'Please enter a phone number we can reach you on.',
            'email.required_if' => 'To order by email we need your email address.',
            'address.required_if' => 'Where should we deliver it?',
        ], ['customer' => 'name']);

        $before = Cart::raw();
        $lines = Cart::lines();
        if (! $lines) {
            return redirect()->route('basket')->with('status', 'Your basket is empty.');
        }
        if ($before != Cart::raw()) {
            return redirect()->route('basket')->withInput()->with('status', 'Some items sold while you were shopping. Please check your basket, then order again.');
        }

        $order = Orders::place(collect($lines)->mapWithKeys(fn ($l) => [$l[0]->id => $l[1]])->all(), $data + ['channel' => 'online']);
        Cart::clear();
        $order->load('items');

        // The shop always gets the email, whichever way the customer chose, so no order is missed
        SafeMail::later(Content::get('order_email'), new OrderPlaced($order, true));
        SafeMail::later($order->email, new OrderPlaced($order, false));

        return redirect()->route('order.thanks', $order)->with('fresh', true);
    }

    public function thanks(Order $order)
    {
        abort_unless($order->channel === 'online', 404);
        $order->load('items');

        return response()->view('site.thanks', ['order' => $order, 'whatsapp' => Content::whatsappUrl(Orders::message($order))])->header('X-Robots-Tag', 'noindex');
    }
}
