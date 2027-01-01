<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/** The same form sent twice (double tap, lost answer) gives back the first result instead of saving again */
class Once
{
    public static function run(?string $token, \Closure $save): mixed
    {
        if (! $token) {
            return $save();
        }
        $key = 'once:' . auth()->id() . ':' . $token;

        return Cache::lock($key . ':lock', 30)->block(15, function () use ($key, $save) {
            if (($done = Cache::get($key)) !== null) {
                return $done;
            }
            Cache::put($key, $done = $save(), now()->addDay());

            return $done;
        });
    }
}
