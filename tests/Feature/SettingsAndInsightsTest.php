<?php

namespace Tests\Feature;

use App\Models\{Product, User, Variant};
use App\Notifications\TestMail;
use App\Support\{Content, Insights};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{DB, Http, Notification};
use Tests\TestCase;

class SettingsAndInsightsTest extends TestCase
{
    use RefreshDatabase;

    private const PHONE = 'Mozilla/5.0 (Linux; Android 14) AppleWebKit/537.36 Chrome/120.0 Mobile Safari/537.36';

    private function as(string $role): void
    {
        $this->actingAs(User::create(['name' => $role, 'email' => uniqid() . '@t.test', 'password' => 'long-password', 'role' => $role]));
    }

    private function visit(string $url, string $ip = '41.90.1.2', array $h = [])
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])->get($url, $h + ['User-Agent' => self::PHONE]);
    }

    public function test_settings_change_the_shop_and_only_admins_reach_them(): void
    {
        $this->as('editor');
        $this->get(route('admin.settings'))->assertForbidden();
        $this->get(route('admin.insights'))->assertForbidden();
        $this->post(route('admin.content.update'), ['whatsapp' => '1', 'shop_name' => 'Hacked'])->assertSessionHasNoErrors();
        $this->assertSame('Amka Creations', Content::get('shop_name'));

        $this->as('admin');
        foreach (array_keys(Content::SETTINGS) as $s) {
            $this->get(route('admin.settings', ['section' => $s]))->assertOk()->assertSee($s);
        }
        $save = fn (string $s, array $d) => $this->post(route('admin.settings.update'), ['section' => $s] + $d);
        $save('Shop details', ['shop_name' => 'Amka', 'city' => 'Nairobi', 'country' => 'Kenya', 'opening_hours' => 'every day'])->assertSessionHasErrors('opening_hours');
        $save('Shop details', ['shop_name' => 'Amka', 'city' => 'Nairobi', 'country' => 'Kenya', 'opening_hours' => "Mo-Fr 08:00-17:00\nSa 09:00-13:00"])->assertSessionHasNoErrors();
        $save('Google and sharing', ['google_verification' => '<meta name="google-site-verification" content="abc_DEF-123" />', 'ga_id' => '"><script>G-AB12CD34'])->assertSessionHasNoErrors();
        $save('Logos', ['logo_mark' => UploadedFile::fake()->image('l.png', 50, 50)])->assertSessionHasNoErrors();
        $logo = Content::get('logo_mark');
        auth()->logout();
        $this->get('/')->assertOk()->assertSee('Mon–Fri 8:00–17:00')->assertSee('Nairobi, Kenya')->assertSee('content="abc_DEF-123"', false)->assertSee('gtag/js?id=G-AB12CD34"', false)->assertSee($logo);
        $this->as('admin');
        $this->get('/')->assertDontSee('gtag/js');
        $save('Logos', ['original_logo_mark' => 1])->assertSessionHasNoErrors();
        $this->assertSame('images/mark.png', Content::get('logo_mark'));
        $this->assertFileDoesNotExist(public_path($logo));
        // What was not on the screen stays as it was
        $this->assertSame('254720339204', Content::get('whatsapp'));
    }

    public function test_the_test_email(): void
    {
        $this->as('admin');
        config(['mail.default' => 'log']);
        $this->post(route('admin.settings.testmail'))->assertSessionHasErrors('mail');
        config(['mail.default' => 'array']);
        Notification::fake();
        $this->post(route('admin.settings.testmail'))->assertSessionHas('status');
        Notification::assertSentOnDemand(TestMail::class);
    }

    public function test_visits_are_counted_without_staff_robots_or_private_addresses(): void
    {
        $p = Product::create(['name' => 'Tote', 'slug' => 'tote', 'price' => 1000, 'published' => true]);
        Variant::create(['product_id' => $p->id, 'name' => 'Standard', 'sku' => 'T1']);
        $this->visit('/', h: ['Referer' => 'https://l.instagram.com/x']);
        $this->visit('/product/tote');
        $this->visit('/old-page')->assertNotFound();
        $this->visit('/wp-login.php')->assertNotFound();
        $this->visit('/shop', '102.0.0.9', ['User-Agent' => 'Googlebot/2.1']);
        $this->visit('/shop', '102.0.0.9', ['CF-IPCountry' => 'KE']);       // pretending to be Cloudflare
        $this->visit('/shop', '104.21.57.177', ['CF-IPCountry' => 'UG', 'X-Forwarded-For' => '197.239.1.1']);
        $rows = DB::table('page_views')->orderBy('id')->get();
        $this->assertSame(['/', '/product/tote', '/old-page', '/shop', '/shop'], $rows->pluck('path')->all());
        $this->assertSame(['instagram.com', $p->id, 1, null, 'UG'], [$rows[0]->referrer, $rows[1]->product_id, (int) $rows[2]->missing, $rows[3]->country_code, $rows[4]->country_code]);
        $this->assertSame(3, $rows->pluck('visitor')->unique()->count());

        $this->as('admin');
        $this->visit('/shop');
        $this->assertSame(5, DB::table('page_views')->count());
        $this->get(route('admin.insights'))->assertOk()->assertSee('Tote')->assertSee('instagram.com')->assertSee('/old-page')->assertDontSee('41.90.1.2');

        Http::fake(['ipwho.is/*' => Http::response(['success' => true, 'country' => 'Kenya', 'country_code' => 'KE', 'city' => 'Nairobi'])]);
        $this->post(route('admin.insights.locate'))->assertSessionHas('status');
        $this->assertSame(0, DB::table('page_views')->whereNotNull('ip')->count());
        foreach (array_keys(\App\Http\Controllers\Admin\InsightController::PERIODS) as $d) {
            $this->get(route('admin.insights', ['d' => $d]))->assertOk()->assertSee('Nairobi, Kenya');
        }
        DB::table('page_views')->update(['ip' => '1.2.3.4', 'created_at' => now()->subDays(3)]);
        Insights::tidy();
        $this->assertSame([5, 0], [DB::table('page_views')->count(), DB::table('page_views')->whereNotNull('ip')->count()]);
    }

    public function test_an_order_address_is_never_kept(): void
    {
        $p = Product::create(['name' => 'Tote', 'slug' => 'tote', 'price' => 1000, 'published' => true]);
        $v = Variant::create(['product_id' => $p->id, 'name' => 'Standard', 'sku' => 'T1']);
        $o = \App\Support\Orders::place([$v->id => 1], ['channel' => 'online', 'via' => 'whatsapp', 'customer' => 'Jane', 'phone' => '0712', 'delivery' => 'pickup']);
        $this->visit(route('order.thanks', $o))->assertOk();
        $this->assertSame('/order', DB::table('page_views')->value('path'));
        $this->assertStringNotContainsString($o->token, json_encode(DB::table('page_views')->get()));
    }
}
