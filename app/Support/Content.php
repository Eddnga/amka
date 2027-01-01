<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

/**
 * Every line, picture and setting of the shop that can be changed in the dashboard (Shop content),
 * with what is used until someone changes it. type: text, textarea, image, url, email, list (one per line)
 */
class Content
{
    /** Only admins change these: where orders go, and how production runs. Editors never see them. */

    public const FIELDS = [
        'Home page' => [
            'strip_text' => ['Line at the very top', 'text', 'Handmade in Kenya. Every order supports training and work for survivors.'],
            'hero_title' => ['Headline', 'text', 'Made by hand. Made to last.'],
            'hero_text' => ['Text under the headline', 'textarea', 'Bags, leather goods, clothing and more, made by women rebuilding their lives. Every order pays for training and dignified work.'],
            'hero_button' => ['Button', 'text', 'Shop the collection'],
            'hero_image' => ['Main photo', 'image', 'images/bags.jpg'],
            'featured_title' => ['Featured products heading', 'text', 'Loved right now'],
            'offers_title' => ['Offers heading', 'text', 'On offer'],
            'new_title' => ['New products heading', 'text', 'Just off the sewing machine'],
            'blog_title' => ['Blog heading', 'text', 'Stories from the workshop'],
            'promises' => ['Four short promises (one per line: Title | text)', 'list', "Handmade in Kenya | Cut, stitched and woven by hand\nOrder your way | On WhatsApp or by email\nPick up or delivery | We agree the cost first\nBuys more than a bag | Supports training and work for survivors"],
        ],
        'Our story' => [
            'story_title' => ['Heading', 'text', 'A skill is a door. A livelihood is a future.'],
            'story_text' => ['Text', 'textarea', "Amka Creations is a social enterprise of Rebirth of a Queen. Survivors and young people train here, earn here and go on to lead.\n\nWhen you buy a bag or a belt, you are paying for someone's next step."],
            'story_image' => ['Photo', 'image', 'images/sewing.jpg'],
        ],
        'Custom and bulk orders' => [
            'custom_title' => ['Heading', 'text', 'Need fifty? Need your logo on it?'],
            'custom_text' => ['Text', 'textarea', 'We make branded bags, uniforms and gifts for companies, schools and events. Tell us what you have in mind.'],
            'custom_message' => ['WhatsApp message that opens', 'text', 'Hello Amka Creations, I would like a custom order.'],
        ],
        'Hub page for young designers' => [
            'hubpage_title' => ['Heading (empty it to hide the page)', 'text', 'Young designer? Your table is ready.'],
            'hubpage_text' => ['Text under the heading', 'textarea', 'You do not need your own workshop to start. Come to the Amka hub, do your own work, and pay for a day, a month or a year.'],
            'hubpage_image' => ['Photo', 'image', 'images/sewing.jpg'],
            'hubpage_points' => ['How it works (one per line: Title | text)', 'list', "Pay for the time you need | Come for one day to finish an order, or book a month or a year and make it your base.\nUse our material | Take what you need from our store and we add it to your bill.\nOr bring your own | Come with your own fabric, leather or thread. We write down what you bring, and it stays yours."],
            'hubpage_care_title' => ['Why we do it, heading', 'text', 'Talent is everywhere. A place to work is not.'],
            'hubpage_care_text' => ['Why we do it, text', 'textarea', "Many young people can design and sew but have nowhere to do it. Survivors and young people already train at Amka. The hub opens the same door to young designers who want to work for themselves."],
            'hubpage_message' => ['WhatsApp message that opens', 'text', 'Hello Amka Creations, I am a designer and I would like to work at your hub.'],
        ],
        'Questions' => [
            'faq_title' => ['Heading', 'text', 'Quick answers'],
            'faqs' => ['Questions and answers (one per line: Question | Answer)', 'list', "How do I order? | Add what you like to your basket and send it on WhatsApp or by email. We reply to confirm it with you.\nHow do I pay? | We send the payment details after we confirm your order. Please do not pay before that.\nHow much is delivery? | It depends on where you are. We tell you the cost before you pay, or you can pick up your order.\nCan I get another size or colour? | Often, yes. Message us on WhatsApp with what you have in mind."],
        ],
        'Newsletter sign-up' => [
            'newsletter_title' => ['Heading', 'text', 'New pieces and stories, in your inbox'],
            'newsletter_text' => ['Text', 'text', 'A short email now and then. Leave any time.'],
        ],
        'Big scrolling text' => [
            'scroll_1' => ['First words (empty both to hide it)', 'text', 'AMKA CREATIONS'],
            'scroll_2' => ['Outlined words', 'text', 'HANDMADE IN KENYA'],
        ],
    ];

    /** "Site settings": who the shop is and how it works. Only admins change these. */
    public const SETTINGS = [
        'Shop details' => [
            'shop_name' => ['Shop name', 'text', 'Amka Creations'],
            'main_site' => ['Main website link', 'url', 'https://therebirthofaqueen.com'],
            'street_address' => ['Address of the shop. Never the address of a shelter or safe house', 'text', ''],
            'city' => ['Town or city', 'text', ''],
            'country' => ['Country', 'text', 'Kenya'],
            'opening_hours' => ['Opening hours, one per line, e.g. Mo-Fr 08:00-17:00', 'list', ''],
            'map_link' => ['Google Maps link', 'url', ''],
        ],
        'Orders and contact' => [
            'whatsapp' => ['WhatsApp number for orders (country code first, e.g. 254712345678)', 'text', '254720339204'],
            'order_email' => ['Email that receives every order', 'email', 'info@therebirthofaqueen.com'],
            'phone' => ['Phone number shown in the shop', 'text', '+254 720 339 204'],
            'contact_email' => ['Email shown in the shop', 'email', 'info@therebirthofaqueen.com'],
            'pickup_text' => ['Pick-up and delivery note at checkout', 'textarea', 'We confirm the delivery cost and time with you before anything is charged.'],
            'pay_text' => ['How to pay (shown after ordering)', 'textarea', 'We will confirm your order and send you the payment details. Please do not pay before we confirm.'],
            'thanks_text' => ['Message after ordering', 'textarea', 'We have your order and will reply to confirm it.'],
        ],
        'Social media' => [
            'social_instagram' => ['Instagram link', 'url', ''],
            'social_facebook' => ['Facebook link', 'url', ''],
            'social_tiktok' => ['TikTok link', 'url', ''],
            'social_youtube' => ['YouTube link', 'url', ''],
            'social_x' => ['X link', 'url', ''],
            'social_linkedin' => ['LinkedIn link', 'url', ''],
        ],
        'Logos' => [
            'logo_mark' => ['Small logo, at the top of the shop and dashboard', 'image', 'images/mark.png'],
            'logo_full' => ['Full logo, on receipts, slips and the sign-in page', 'image', 'images/logo.png'],
            'logo_footer' => ['Light logo, on the dark footer', 'image', 'images/logo-teal.png'],
            'site_icon' => ['Icon in the browser tab and on phones (square, 512 × 512)', 'image', 'images/icon-512.png'],
        ],
        'Google and sharing' => [
            'seo_title' => ['Title on Google', 'text', 'Amka Creations | Handmade bags, leather and clothing in Kenya'],
            'seo_description' => ['Description on Google', 'textarea', 'Shop handmade bags, leather goods, clothing and gifts from Amka Creations, a social enterprise of Rebirth of a Queen in Kenya.'],
            'share_image' => ['Picture when the shop is shared (1200×630)', 'image', 'images/share.jpg'],
            'google_review_url' => ['Link where customers can write a Google review', 'url', ''],
            'google_verification' => ['Google Search Console code (paste the whole HTML tag or just the code)', 'text', ''],
            'bing_verification' => ['Bing Webmaster code (paste the whole tag or just the code)', 'text', ''],
            'ga_id' => ['Google Analytics ID, like G-AB12CD34EF. It uses cookies; Visitor insights works without it', 'text', ''],
        ],
        'Designer hub' => [
            'hub_margin' => ['Added to the cost of Amka\'s material when a designer takes it, in percent', 'text', '20'],
            'hub_note' => ['Line at the bottom of a designer\'s statement, like how to pay', 'text', ''],
        ],
        'Newsletter' => [
            'newsletter_per_hour' => ['Most newsletter emails to send in one hour. Your hosting has a limit; ask them, and stay well under it', 'text', '100'],
            'newsletter_foot' => ['Line at the bottom of every newsletter, saying who it is from', 'text', 'Amka Creations, a social enterprise of Rebirth of a Queen, Kenya'],
        ],
        'Production and receipts' => [
            'production_stages' => ['Production stages, in order (one per line)', 'list', "Cutting\nMaking\nFinishing\nQuality check"],
            'receipt_footer' => ['Message at the bottom of receipts', 'text', 'Thank you. Your purchase supports training and work for survivors.'],
        ],
    ];

    public static function definition(string $key): ?array
    {
        foreach (self::FIELDS + self::SETTINGS as $fields) {
            if (isset($fields[$key])) {
                return $fields[$key];
            }
        }

        return null;
    }

    public static function all(): array
    {
        try {
            return Cache::rememberForever('shop.settings', fn () => Setting::pluck('value', 'key')->all());
        } catch (\Throwable) {
            return [];   // before the tables exist (setup page)
        }
    }

    /** A saved empty value stays empty (so a text can be removed); only never-saved fields use the default */
    public static function get(string $key): string
    {
        $all = self::all();

        return (string) (array_key_exists($key, $all) ? $all[$key] : (self::definition($key)[2] ?? ''));
    }

    public static function lines(string $key): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', self::get($key)))));
    }

    /** "Title | text" lines as [[title, text], ...] */
    public static function pairs(string $key): array
    {
        return array_map(fn ($l) => array_map('trim', explode('|', $l, 2)) + [1 => ''], self::lines($key));
    }

    public static function image(string $key): string { return Media::url(self::get($key)); }

    public static function set(array $values): void
    {
        foreach ($values as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
        Cache::forget('shop.settings');
    }

    public static function whatsappUrl(?string $text = null, ?string $number = null): ?string
    {
        $n = preg_replace('/\D+/', '', $number ?? self::get('whatsapp'));
        if (str_starts_with($n, '0')) {
            $n = '254' . substr($n, 1);      // 0712... typed the local way
        }

        return $n ? "https://wa.me/{$n}" . ($text ? '?text=' . rawurlencode($text) : '') : null;
    }

    public static function telUrl(): ?string
    {
        $n = preg_replace('/[^\d+]/', '', self::get('phone'));

        return $n ? "tel:{$n}" : null;
    }

    public static function socials(): array
    {
        $out = [];
        foreach (['instagram' => 'Instagram', 'facebook' => 'Facebook', 'tiktok' => 'TikTok', 'youtube' => 'YouTube', 'x' => 'X', 'linkedin' => 'LinkedIn'] as $k => $name) {
            if ($url = self::get("social_{$k}")) {
                $out[$name] = $url;
            }
        }

        return $out;
    }

    public static function place(): string
    {
        return self::get('street_address') . self::get('city') === '' ? '' : implode(', ', array_filter([self::get('street_address'), self::get('city'), self::get('country')]));
    }

    /** "Mo-Fr 08:00-17:00" shown as "Mon–Fri 8:00–17:00" */
    public static function hours(): array
    {
        $days = ['Mo' => 'Mon', 'Tu' => 'Tue', 'We' => 'Wed', 'Th' => 'Thu', 'Fr' => 'Fri', 'Sa' => 'Sat', 'Su' => 'Sun'];

        return array_map(fn ($l) => preg_replace(['/\b0(\d:)/', '/-/'], ['$1', '–'], preg_replace_callback('/\b(Mo|Tu|We|Th|Fr|Sa|Su)\b/', fn ($m) => $days[$m[1]], $l)), self::lines('opening_hours'));
    }

    /** The lines Google can read */
    public static function hoursForSchema(?string $text = null): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', $text ?? self::get('opening_hours'))),
            fn ($l) => (bool) preg_match('/^(Mo|Tu|We|Th|Fr|Sa|Su)([-,](Mo|Tu|We|Th|Fr|Sa|Su))* \d{2}:\d{2}-\d{2}:\d{2}$/', $l)));
    }

    /** The code inside a pasted <meta content="..."> tag, or the code itself */
    public static function code(string $key): ?string
    {
        $v = preg_match('/content=["\']([^"\']+)["\']/i', self::get($key), $m) ? $m[1] : self::get($key);

        return preg_match('/^[A-Za-z0-9_\-]{6,100}$/', $v) ? $v : null;
    }

    public static function gaId(): ?string
    {
        return preg_match('/\b(G-[A-Z0-9]{4,20})\b/i', self::get('ga_id'), $m) ? strtoupper($m[1]) : null;
    }

    /** What may be typed in each kind of box */
    public static function rules(array $fields): array
    {
        return array_map(fn ($f) => match ($f[1]) {
            'image' => Media::RULE,
            'url' => ['nullable', 'url:http,https', 'max:500'],
            'email' => ['nullable', 'email', 'max:160'],
            'text' => ['nullable', 'string', 'max:300'],
            default => ['nullable', 'string', 'max:5000'],
        }, $fields);
    }
}
