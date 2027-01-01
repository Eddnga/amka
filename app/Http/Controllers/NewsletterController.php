<?php

namespace App\Http\Controllers;

use App\Models\Subscriber;
use Illuminate\Http\Request;

class NewsletterController extends Controller
{
    public function join(Request $request)
    {
        $back = back()->withFragment('newsletter');
        $thanks = 'Thank you. You are on the list, and you can leave any time.';
        if ($request->filled('website')) {
            return $back->with('joined', $thanks);      // a robot filled in the hidden box
        }
        $v = validator($request->only('email'), ['email' => ['required', 'string', 'email:rfc', 'max:160', 'regex:/\.[a-z]{2,}$/i']], ['email.*' => 'Please check your email address.']);
        if ($v->fails()) {
            return $back->withErrors($v, 'newsletter')->withInput($request->only('email'));
        }
        Subscriber::join($v->validated()['email'], 'Shop');

        // The same answer for everyone, so nobody can find out who is on the list
        return $back->with('joined', $thanks);
    }

    /** Opening the link only asks: email programs open links by themselves to check them */
    public function leave(Subscriber $subscriber)
    {
        return response()->view('site.leave', ['s' => $subscriber])->header('X-Robots-Tag', 'noindex')->header('Referrer-Policy', 'no-referrer');
    }

    public function left(Subscriber $subscriber)
    {
        $subscriber->update(['left_at' => $subscriber->left_at ?? now()]);

        return $this->leave($subscriber);
    }
}
