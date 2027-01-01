<?php

namespace Database\Seeders;

use App\Models\{Category, Material, Product, Supplier, User, Variant};
use App\Support\{Orders, Production, Stock};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\{Auth, File};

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
        foreach ([['Demo Admin', 'admin@demo.test', 'admin'], ['Demo Production', 'production@demo.test', 'production'], ['Demo Cashier', 'cashier@demo.test', 'cashier'], ['Demo Editor', 'editor@demo.test', 'editor']] as [$n, $e, $r]) {
            User::create(['name' => $n, 'email' => $e, 'password' => 'demo-password', 'role' => $r]);
        }
        Auth::login(User::first());

        $shop = Supplier::create(['name' => 'Sample Textiles', 'phone' => '0700 000 001']);
        $tannery = Supplier::create(['name' => 'Sample Tannery', 'phone' => '0700 000 002']);
        $m = [];
        foreach ([['Woven sisal panel', 'pieces', 10, 80, 250, $shop, 'INV-101'], ['Leather, brown', 'sq ft', 20, 120, 180, $tannery, 'INV-207'], ['Lining fabric', 'metres', 15, 40, 220, $shop, 'INV-101'], ['Thread', 'rolls', 5, 4, 150, $shop, 'INV-102'], ['Drawstring cord', 'metres', 10, 80, 30, $shop, 'INV-102'], ['Kitenge fabric', 'metres', 10, 30, 350, $shop, 'INV-103']] as [$n, $u, $low, $q, $c, $s, $ref]) {
            $m[$n] = Material::create(['name' => $n, 'unit' => $u, 'low_stock' => $low]);
            Stock::add($m[$n], $q, $c, 'received', null, ['supplier_id' => $s->id, 'reference' => $ref, 'received_on' => today()->subDays(12)]);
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
        Auth::logout();
    }
}
