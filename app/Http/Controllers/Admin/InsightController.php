<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Order, OrderItem, Product};
use App\Support\Insights;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InsightController extends Controller
{
    public const PERIODS = [1 => 'Today', 7 => '7 days', 30 => '30 days', 90 => '90 days'];

    public function index(Request $request)
    {
        $days = array_key_exists((int) $request->query('d'), self::PERIODS) ? (int) $request->query('d') : 7;
        $from = today()->subDays($days - 1);
        $before = $from->copy()->subDays($days);
        $all = fn () => DB::table('page_views')->where('created_at', '>=', $from);
        $hits = fn () => $all()->where('missing', false);
        $sum = fn ($q) => $q->selectRaw('count(*) as views, count(distinct visitor) as people')->first();
        $top = fn (string $by, int $n = 8) => $hits()->whereNotNull($by)->selectRaw("$by as k, count(distinct visitor) as n")->groupBy($by)->orderByDesc('n')->limit($n)->pluck('n', 'k');
        $orders = fn ($a, $b = null) => Order::where('channel', 'online')->where('status', '!=', 'cancelled')->where('created_at', '>=', $a)->when($b, fn ($q) => $q->where('created_at', '<', $b))->count();

        // One bar for each hour of today, or for each day
        $part = $days === 1 ? 'substr(created_at, 12, 2)' : 'substr(created_at, 1, 10)';
        $rows = $hits()->selectRaw("$part as k, count(*) as views, count(distinct visitor) as people")->groupByRaw($part)->get()->keyBy('k');
        $series = $days === 1
            ? collect(range(0, 23))->map(fn ($h) => [sprintf('%02d:00', $h), $rows[sprintf('%02d', $h)] ?? null])
            : collect(range($days - 1, 0))->map(fn ($i) => [today()->subDays($i)->format('j M'), $rows[today()->subDays($i)->toDateString()] ?? null]);

        $looked = $hits()->whereNotNull('product_id')->selectRaw('product_id, count(distinct visitor) as n')->groupBy('product_id')->orderByDesc('n')->limit(8)->pluck('n', 'product_id');
        $ordered = OrderItem::join('variants', 'variants.id', '=', 'order_items.variant_id')->join('orders', 'orders.id', '=', 'order_items.order_id')->where('orders.channel', 'online')->where('orders.status', '!=', 'cancelled')
            ->where('orders.created_at', '>=', $from)->whereIn('variants.product_id', $looked->keys())->selectRaw('variants.product_id as id, sum(order_items.qty) as n')->groupBy('variants.product_id')->pluck('n', 'id');

        return view('admin.insights', [
            'days' => $days, 'now' => $sum($hits()), 'was' => $sum(DB::table('page_views')->where('missing', false)->where('created_at', '>=', $before)->where('created_at', '<', $from)),
            'orders' => $orders($from), 'ordersWas' => $orders($before, $from),
            'live' => DB::table('page_views')->where('created_at', '>=', now()->subMinutes(5))->distinct()->count('visitor'),
            'steps' => ['Visited the shop' => $sum($hits())->people, 'Looked at a product' => $hits()->whereNotNull('product_id')->distinct()->count('visitor'), 'Opened the basket' => $hits()->where('path', '/basket')->distinct()->count('visitor'), 'Sent an order' => $hits()->where('path', '/order')->distinct()->count('visitor')],
            'series' => $series->map(fn ($s) => [$s[0], (int) ($s[1]->views ?? 0), (int) ($s[1]->people ?? 0)]),
            'pages' => $hits()->whereNull('product_id')->where('path', '!=', '/order')->selectRaw('path, max(title) as title, count(*) as n, count(distinct visitor) as people')->groupBy('path')->orderByDesc('people')->limit(8)->get(),
            'products' => Product::withTrashed()->findMany($looked->keys())->map(fn ($p) => ['product' => $p, 'looked' => $looked[$p->id], 'ordered' => (int) ($ordered[$p->id] ?? 0)])->sortByDesc('looked')->values(),
            'missing' => $all()->where('missing', true)->selectRaw('path, count(*) as n')->groupBy('path')->orderByDesc('n')->limit(6)->pluck('n', 'path'),
            'refs' => $top('referrer'), 'direct' => $hits()->whereNull('referrer')->distinct()->count('visitor'), 'devices' => $top('device'), 'browsers' => $top('browser', 6),
            'countries' => $hits()->whereNotNull('country')->selectRaw('country, max(country_code) as cc, count(distinct visitor) as n')->groupBy('country')->orderByDesc('n')->limit(8)->get(),
            'cities' => $hits()->whereNotNull('city')->selectRaw('city, country, max(country_code) as cc, count(distinct visitor) as n')->groupBy('city', 'country')->orderByDesc('n')->limit(8)->get(),
            'unplaced' => DB::table('page_views')->whereNotNull('ip')->distinct()->count('ip'),
            'latest' => DB::table('page_views')->where('missing', false)->where('created_at', '>=', now()->subDays(7))->selectRaw('visitor, min(id) as first_id, max(created_at) as seen, count(*) as n, max(city) as city, max(country) as country, max(country_code) as cc, max(device) as device, max(browser) as browser, max(referrer) as referrer')
                ->groupBy('visitor')->orderByDesc('seen')->limit(15)->get()->pipe(fn ($v) => $v->each(fn ($x) => $x->first = null)->tap(function ($v) {
                    $first = DB::table('page_views')->whereIn('id', $v->pluck('first_id'))->pluck('title', 'id');
                    $v->each(fn ($x) => $x->first = $first[$x->first_id] ?? '');
                })),
        ]);
    }

    public function locate()
    {
        $n = Insights::locate(40);

        return back()->with('status', $n ? "Found the towns of {$n} more " . ($n === 1 ? 'visitor.' : 'visitors.') : 'No more towns could be found right now.');
    }
}
