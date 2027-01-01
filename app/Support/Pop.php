<?php

namespace App\Support;

/**
 * Everything that is added or created opens in a pop-up over the page the person is on.
 * admin.js asks for the form with an X-Pop header. Opened any other way (a bookmark, a new tab),
 * the address goes to its list page, which opens the pop-up by itself.
 */
class Pop
{
    public static function show(string $view, array $data, string $listRoute)
    {
        return request()->hasHeader('X-Pop') ? view($view, $data) : redirect()->route($listRoute)->with('pop', request()->getRequestUri());
    }

    /** The answer after a pop-up form is saved */
    public static function saved(string $url, ?string $status = null)
    {
        if ($status) {
            session()->flash('status', $status);
        }

        return request()->expectsJson() ? response()->json(['go' => $url]) : redirect($url);
    }
}
