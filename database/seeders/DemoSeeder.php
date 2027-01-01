<?php

namespace Database\Seeders;

use App\Models\{Category, Designer, HubPlan, InventoryItem, InventoryRequest, Material, Newsletter, Product, Subscriber, Supplier, User, Variant};
use App\Support\{Deliveries, Hub, Inventory, Orders, Production, Stock};
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{Auth, DB, File};

/**
 * Made-up products, prices, suppliers and orders, for trying the system on your own PC:
 *   php artisan db:seed --class=DemoSeeder
 * It refuses to run on the live shop.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction() || Product::exists()) {
            $this->command?->warn('Skipped: this is the live shop, or there are already products.');

            return;
        }
        $this->call(DatabaseSeeder::class);
        foreach ([['Demo Admin', 'admin@demo.test', 'admin'], ['Demo Production', 'production@demo.test', 'production'], ['Demo Cashier', 'cashier@demo.test', 'cashier'], ['Demo Editor', 'editor@demo.test', 'editor'], ['Demo Storekeeper', 'store@demo.test', 'store']] as [$n, $e, $r]) {
            User::create(['name' => $n, 'email' => $e, 'password' => 'demo-password', 'role' => $r]);
        }
        Auth::login(User::first());

        $shop = Supplier::create(['name' => 'Sample Textiles', 'phone' => '0700 000 001']);
        $tannery = Supplier::create(['name' => 'Sample Tannery', 'phone' => '0700 000 002']);
        $m = $came = [];
        foreach ([['Woven sisal panel', 'pieces', 10, 80, 250, $shop, 'INV-101'], ['Leather, brown', 'sq ft', 20, 120, 180, $tannery, 'INV-207'], ['Lining fabric', 'metres', 15, 40, 220, $shop, 'INV-101'], ['Thread', 'rolls', 5, 4, 150, $shop, 'INV-102'], ['Drawstring cord', 'metres', 10, 80, 30, $shop, 'INV-102'], ['Kitenge fabric', 'metres', 10, 30, 350, $shop, 'INV-103']] as [$n, $u, $low, $q, $c, $s, $ref]) {
            $m[$n] = Material::create(['name' => $n, 'unit' => $u, 'low_stock' => $low]);
            $came[$s->name . '|' . $ref][] = ['type' => 'material', 'id' => $m[$n]->id, 'qty' => $q, 'cost' => $q * $c];
        }
        foreach ($came as $k => $lines) {
            [$from, $ref] = explode('|', $k);
            // A tiny sample picture stands in for the photo of the invoice
            $img = imagecreatetruecolor(420, 560);
            imagefill($img, 0, 0, imagecolorallocate($img, 255, 255, 255));
            foreach (["SAMPLE INVOICE", $ref, $from, 'Not a real paper'] as $row => $text) {
                imagestring($img, 5, 40, 50 + $row * 40, $text, imagecolorallocate($img, 42, 20, 58));
            }
            imagepng($img, $tmp = tempnam(sys_get_temp_dir(), 'amka'));
            Deliveries::receive($lines, today()->subDays(12)->toDateString(), $from, null, $ref === 'INV-103' ? [] : [['kind' => 'invoice', 'number' => $ref, 'file' => new UploadedFile($tmp, 'sample.png', 'image/png', null, true)]]);
            @unlink($tmp);
        }

        $cats = Category::pluck('id', 'name');
        $bag = ['Woven sisal panel' => 1, 'Leather, brown' => 1.5, 'Lining fabric' => .5, 'Drawstring cord' => 1, 'Thread' => .02];
        $p = [];
        foreach ([
            ['Woven basket tote', 'Bags', 3200, 'basket-bag', ['Standard'], $bag, true, 'A roomy woven tote with leather handles and a drawstring lining.'],
            ['Yellow bucket bag', 'Bags', 2800, 'bucket-yellow', ['Small', 'Large'], $bag, true, 'Cream and yellow weave, black leather trim, closes with a cord.'],
            ['Blue bucket bag', 'Bags', 2800, 'bucket-blue', ['Standard'], $bag, true, 'Cream and blue weave with a leather shoulder strap.'],
            ['Striped market bag', 'Bags', 2500, 'striped', ['Standard'], $bag, true, 'Yellow and orange stripes that stand out at any market.'],
            ['Leather journal cover', 'Leather goods', 1800, 'journal', ['A5', 'A6'], ['Leather, brown' => 2, 'Thread' => .01], false, 'Hand-stitched leather that gets better with age.'],
            ['Kitenge apron', 'Clothing', 1500, null, ['Standard'], ['Kitenge fabric' => 1.5, 'Thread' => .01], false, 'Bright cotton apron with a deep front pocket.'],
        ] as $i => [$n, $c, $price, $photo, $sizes, $recipe, $star, $line]) {
            $photos = [];
            if ($photo) {
                File::ensureDirectoryExists(public_path('uploads/products'));
                File::copy(__DIR__ . "/demo/{$photo}.jpg", public_path("uploads/products/demo-{$photo}.jpg"));
                $photos[] = "uploads/products/demo-{$photo}.jpg";
            }
            $p[$i] = Product::create(['name' => $n, 'slug' => Product::uniqueSlug($n), 'category_id' => $cats[$c], 'price' => $price, 'summary' => $line, 'description' => 'Sample text. Write how it is made, its size and what makes it special.', 'materials_care' => 'Sample text. Wipe with a dry cloth and keep out of strong sun.', 'photos' => $photos, 'published' => true, 'featured' => $star, 'made_to_order' => $i === 5, 'low_stock' => 2, 'sort' => $i]);
            foreach ($sizes as $k => $s) {
                Variant::create(['product_id' => $p[$i]->id, 'name' => $s, 'sku' => 'DEMO-' . ($i + 1) . ($k ? 'B' : 'A'), 'price' => $k === 1 && $i === 1 ? 3400 : null, 'sort' => $k]);
            }
            foreach ($recipe as $mat => $q) {
                $p[$i]->recipe()->create(['material_id' => $m[$mat]->id, 'qty' => $q]);
            }
        }

        $p[3]->update(['old_price' => 3000]);
        $p[0]->update(['old_price' => 3800]);

        $v = fn ($i, $k = 0) => $p[$i]->variants()->get()[$k];
        foreach ([[$v(0), 12], [$v(1), 10], [$v(1, 1), 4], [$v(2), 9], [$v(3), 3], [$v(4), 10]] as [$var, $n]) {
            $b = Production::plan(['variant_id' => $var->id, 'planned' => $n, 'team' => 'Team A']);
            Production::start($b);
            foreach (array_slice(Production::stages(), 1) as $s) {
                Production::moveTo($b, $s, null);
            }
            Production::finish($b, $n - ($n > 7 ? 1 : 0), $n > 7 ? 1 : 0, 300 * $n, 50 * $n, null);
        }
        $b = Production::plan(['variant_id' => $v(4, 1)->id, 'planned' => 10, 'team' => 'Team B', 'due_on' => today()->addDays(5)]);
        Production::start($b);
        Production::moveTo($b, Production::stages()[1], null);
        Production::plan(['variant_id' => $v(5)->id, 'planned' => 6, 'team' => 'Team A', 'due_on' => today()->addDays(9)]);

        Orders::sell([$v(0)->id => 1, $v(4)->id => 2], [], 'cash', null, 7000);
        Orders::sell([$v(1)->id => 1], ['customer' => 'Sample Customer'], 'mpesa', 'SAMPLE123', null);
        $o = Orders::place([$v(2)->id => 1, $v(3)->id => 1], ['channel' => 'online', 'via' => 'whatsapp', 'customer' => 'Sample Buyer', 'phone' => '0700 000 003', 'delivery' => 'delivery', 'address' => 'Sample Street, Nairobi']);
        Orders::setStatus($o, 'confirmed');
        Orders::place([$v(5)->id => 2], ['channel' => 'online', 'via' => 'email', 'customer' => 'Another Buyer', 'phone' => '0700 000 004', 'email' => 'buyer@demo.test', 'delivery' => 'pickup', 'note' => 'Needed for a cooking class.']);
        foreach ([1, 2, 3, 5, 6, 8, 9, 11, 12] as $d) {
            $o = Orders::sell([$v($d % 3)->id => 1], [], 'mpesa', 'SAMPLE' . $d, null);
            $o->forceFill(['created_at' => now()->subDays($d)])->save();
            $o->payments()->update(['created_at' => now()->subDays($d)]);
        }
        $it = [];
        foreach ([['Sewing machine, portable', 'SM-01', 'Machines', 'pcs', 4, 0, 18000, true, 'Store room'], ['Tailoring scissors', 'TS-10', 'Tools', 'pcs', 12, 3, 650, true, 'Shelf A'], ['Leather punch set', 'LP-02', 'Tools', 'sets', 3, 1, 1400, true, 'Shelf A'],
            ['Measuring tape', 'MT-05', 'Tools', 'pcs', 15, 4, 120, true, 'Shelf A'], ['Machine needles', 'MN-90', 'Supplies', 'packets', 6, 8, 150, false, 'Drawer 2'], ['Gift bags, white', 'GB-20', 'Packaging', 'pcs', 200, 50, 35, false, 'Shelf C'], ['Receipt rolls', 'RR-80', 'Office', 'rolls', 10, 3, 90, false, 'Drawer 1']] as [$n, $code, $cat, $unit, $qty, $low, $cost, $back, $where]) {
            $it[$n] = InventoryItem::create(['name' => $n, 'code' => $code, 'category' => $cat, 'unit' => $unit, 'low_level' => $low, 'unit_cost' => $cost, 'returnable' => $back, 'location' => $where]);
            Inventory::receive($it[$n], $qty, 'Sample stock');
        }
        $maker = User::where('role', 'production')->first();
        $desk = fn ($who, $n, $q, $due = null) => Inventory::desk('out', $who, [['id' => $it[$n]->id, 'qty' => $q, 'due' => $due]]);
        $desk(['person_id' => $maker->id, 'note' => 'For Team A'], 'Tailoring scissors', 3, today()->addDays(3)->toDateString());
        $desk(['name' => 'Sample Trainee', 'phone' => '0700 000 005'], 'Measuring tape', 1, today()->subDays(2)->toDateString());
        $desk(['person_id' => $maker->id], 'Gift bags, white', 40);
        InventoryRequest::create(['item_id' => $it['Receipt rolls']->id, 'quantity' => 2, 'user_id' => User::where('role', 'cashier')->value('id'), 'reason' => 'The POS printer is almost out']);
        [$day, $month] = [HubPlan::create(['name' => 'Daily desk', 'period' => 'day', 'price' => 500]), HubPlan::create(['name' => 'Monthly desk', 'period' => 'month', 'price' => 8000])];
        HubPlan::create(['name' => 'Yearly desk', 'period' => 'year', 'price' => 80000]);
        $wanja = Designer::create(['name' => 'Sample Wanja', 'phone' => '0700 000 011', 'craft' => 'Kitenge dresses']);
        Hub::book($wanja, $month, today()->subDays(26));
        Hub::pay($wanja, 8000, 'mpesa', 'SAMPLE1');
        Hub::checkIn($wanja, null);
        $juma = Designer::create(['name' => 'Sample Juma', 'phone' => '0700 000 012', 'craft' => 'Leather bags']);
        Hub::checkIn($juma, $day);
        Hub::giveMaterial($juma, Material::where('stock', '>', 3)->orderBy('id')->first(), 2, null);
        Hub::good($juma->goods()->create(['name' => 'Cow hide, brown', 'unit' => 'sq ft']), 'brought', 20);
        Hub::good($juma->goods()->first(), 'used', 6, 'Two bags');
        // Made-up visits, so Visitor insights has something to show
        $seen = [];
        foreach (range(0, 29) as $d) {
            foreach (range(1, 6 + (29 - $d) % 7 + intdiv(29 - $d, 6)) as $i) {
                $at = now()->subDays($d)->setTime(0, 0)->addMinutes(($i * 97 + $d * 31) % 1380);
                if ($at->isFuture()) {
                    $at = now()->subMinutes($i);
                }
                $who = ['visitor' => substr(md5("$d-$i"), 0, 16), 'device' => $i % 4 ? 'Phone' : 'Computer', 'browser' => ['Chrome', 'Chrome', 'Safari', 'Opera', 'Samsung Internet'][$i % 5], 'referrer' => [null, null, 'instagram.com', 'google.com', 'therebirthofaqueen.com', 'facebook.com'][($i + $d) % 6]]
                    + [['country' => 'Kenya', 'country_code' => 'KE', 'city' => 'Nairobi'], ['country' => 'Kenya', 'country_code' => 'KE', 'city' => 'Mombasa'], ['country' => 'Kenya', 'country_code' => 'KE', 'city' => 'Nairobi'], ['country' => 'Uganda', 'country_code' => 'UG', 'city' => 'Kampala'], ['country' => 'United States', 'country_code' => 'US', 'city' => 'New York']][($i * 3 + $d) % 5];
                $seen[] = $who + ['path' => '/', 'title' => 'Amka Creations', 'product_id' => null, 'created_at' => $at];
                if ($i % 3) {
                    $x = $p[($i + $d) % count($p)];
                    $seen[] = $who + ['path' => '/product/' . $x->slug, 'title' => $x->name, 'product_id' => $x->id, 'created_at' => $at];
                }
                if ($i % 5 === 1) {
                    $seen[] = $who + ['path' => '/basket', 'title' => 'Basket', 'product_id' => null, 'created_at' => $at];
                }
                if ($i % 9 === 1) {
                    $seen[] = $who + ['path' => '/order', 'title' => 'Order sent', 'product_id' => null, 'created_at' => $at];
                }
            }
        }
        foreach (array_chunk($seen, 100) as $rows) {
            DB::table('page_views')->insert($rows);
        }
        foreach (['amina', 'brian', 'chebet', 'david'] as $n) {
            Subscriber::join("{$n}@example.com", 'Shop');
        }
        Newsletter::create(['subject' => 'New bags this month', 'intro' => 'Three new pieces, and how they are made', 'body' => '<p>Hello,</p><p>Three new bags are in the shop this month. This is a sample newsletter.</p>', 'photo' => 'images/bags.jpg', 'user_id' => User::where('role', 'editor')->value('id')]);
        $this->call(BlogSeeder::class);
        Auth::logout();
    }
}
