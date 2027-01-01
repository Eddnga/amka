<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Http};
use Symfony\Component\HttpFoundation\Response;

/**
 * Visitor insights: a light page-view log on our own server, after the one on the CHED site.
 * No cookies. Bots and staff who are signed in are not counted. Because this shop belongs to an organisation that
 * protects survivors, a visitor's internet address is thrown away once the town is known, and after 2 days at most.
 */
class Insights
{
    public const KEEP_DAYS = 180;

    /** Called after a page has been sent, so it never slows anyone down */
    public static function track(Request $request, Response $response): void
    {
        $code = $response->getStatusCode();
        $ua = (string) $request->userAgent();
        $path = '/' . ltrim($request->path(), '/');
        if (! $request->isMethod('GET') || ! in_array($code, [200, 404], true) || ! str_contains((string) $response->headers->get('Content-Type'), 'text/html')
            || self::isBot($ua) || auth()->check() || ($code === 404 && preg_match('#\.\w{2,5}$|^/(wp-|\.|vendor|cgi)#i', $path))) {
            return;
        }
        try {
            // The address of a customer's order is private, so only "an order was sent" is kept
            if (str_starts_with($path, '/newsletter/')) {
                return;      // a private link from someone's email
            }
            $order = str_starts_with($path, '/order/');
            $title = preg_match('#<title>(.*?)</title>#s', (string) $response->getContent(), $m) ? html_entity_decode(trim($m[1]), ENT_QUOTES | ENT_HTML5) : null;
            $ip = (string) $request->ip();
            $from = (string) parse_url((string) $request->headers->get('referer'), PHP_URL_HOST);
            $product = $request->route('product');
            // Cloudflare already knows the country, when the visit really came through it
            $cc = $request->isFromTrustedProxy() ? strtoupper((string) $request->header('CF-IPCountry')) : '';
            $cc = preg_match('/^[A-Z]{2}$/', $cc) && ! in_array($cc, ['XX', 'T1'], true) ? $cc : null;

            DB::table('page_views')->insert([
                'path' => $order ? '/order' : mb_substr($path, 0, 255), 'title' => $order ? 'Order sent' : ($title ? mb_substr($title, 0, 160) : null),
                'product_id' => $product instanceof Product ? $product->id : null,
                'visitor' => substr(hash_hmac('sha256', $ip . '|' . $ua . '|' . now()->toDateString(), (string) config('app.key')), 0, 16),
                'ip' => self::isPrivateIp($ip) ? null : $ip, 'country_code' => $cc, 'country' => $cc ? self::countryName($cc) : null,
                'referrer' => $from === '' || $from === $request->getHost() ? null : mb_substr(preg_replace('/^(www|m|l|lm)\./', '', $from), 0, 120),
                'device' => self::device($ua), 'browser' => self::browser($ua), 'missing' => $code === 404, 'created_at' => now(),
            ]);
            if (random_int(1, 200) === 1) {
                self::tidy();
            }
        } catch (\Throwable $e) {
            report($e);      // insights must never break the shop
        }
    }

    public static function tidy(): void
    {
        DB::table('page_views')->where('created_at', '<', now()->subDays(self::KEEP_DAYS))->delete();
        DB::table('page_views')->whereNotNull('ip')->where('created_at', '<', now()->subDays(2))->update(['ip' => null]);
    }

    /** Find the towns of a few recent visits, then forget their addresses. Returns how many were found. */
    public static function locate(int $max = 20): int
    {
        $start = microtime(true);
        $found = 0;
        foreach (DB::table('page_views')->whereNotNull('ip')->distinct()->limit($max)->pluck('ip') as $ip) {
            if (microtime(true) - $start > 8) {
                break;       // never keep the page waiting long
            }
            try {
                $j = Http::timeout(4)->connectTimeout(3)->get('https://ipwho.is/' . rawurlencode($ip), ['fields' => 'success,country,country_code,city'])->json();
            } catch (\Throwable) {
                break;       // no connection: try again another time
            }
            if (! empty($j['success'])) {
                $cut = fn ($v, $n) => ($v = mb_substr((string) $v, 0, $n)) !== '' ? $v : null;
                DB::table('page_views')->where('ip', $ip)->update(['country' => $cut($j['country'] ?? '', 80), 'country_code' => $cut($j['country_code'] ?? '', 2), 'city' => $cut($j['city'] ?? '', 80), 'ip' => null]);
                $found++;
            }
        }

        return $found;
    }

    public static function isBot(string $ua): bool
    {
        return $ua === '' || (bool) preg_match('/bot|crawl|spider|slurp|facebookexternalhit|whatsapp|telegram|preview|monitor|curl|wget|python|httpclient|headless|lighthouse|pingdom|uptime|scan/i', $ua);
    }

    public static function device(string $ua): string
    {
        return match (true) {
            (bool) preg_match('/iPad|Tablet|(Android(?!.*Mobile))/i', $ua) => 'Tablet',
            (bool) preg_match('/Mobi|iPhone|Android/i', $ua) => 'Phone',
            default => 'Computer',
        };
    }

    public static function browser(string $ua): string
    {
        foreach (['Edg/' => 'Edge', 'OPR/' => 'Opera', 'Opera' => 'Opera', 'SamsungBrowser' => 'Samsung Internet', 'Instagram' => 'Instagram', 'FBAN' => 'Facebook', 'FBAV' => 'Facebook', 'Firefox/' => 'Firefox', 'Chrome/' => 'Chrome', 'CriOS' => 'Chrome', 'Safari/' => 'Safari'] as $sign => $name) {
            if (str_contains($ua, $sign)) {
                return $name;
            }
        }

        return 'Other';
    }

    public static function flag(?string $cc): string
    {
        $cc = strtoupper((string) $cc);

        return preg_match('/^[A-Z]{2}$/', $cc) ? mb_chr(0x1F1E6 + ord($cc[0]) - 65) . mb_chr(0x1F1E6 + ord($cc[1]) - 65) . ' ' : '';
    }

    private static function countryName(string $cc): string
    {
        return class_exists(\Locale::class) ? (\Locale::getDisplayRegion('-' . $cc, 'en') ?: $cc) : $cc;
    }

    private static function isPrivateIp(string $ip): bool
    {
        return ! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
    }
}
