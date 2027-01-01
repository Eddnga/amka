<?php

namespace Tests\Feature;

use App\Models\{Batch, Lot, Material, Movement, Order, Product, Supplier, User, Variant};
use App\Notifications\OrderPlaced;
use App\Support\{Content, Orders, Production, Stock, StockShort};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ShopTest extends TestCase
{
    use RefreshDatabase;

    private function as(string $role): User
    {
        $u = User::create(['name' => ucfirst($role), 'email' => uniqid() . '@t.test', 'password' => 'long-password', 'role' => $role]);
        $this->actingAs($u);

        return $u;
    }

    private function product(array $data = [], float $stock = 0, float $cost = 100): Variant
    {
        $p = Product::create($data + ['name' => 'Tote', 'slug' => 'tote-' . uniqid(), 'price' => 1000, 'published' => true]);
        $v = Variant::create(['product_id' => $p->id, 'name' => 'Standard', 'sku' => strtoupper(uniqid())]);
        if ($stock) {
            Stock::add($v, $stock, $cost, 'opening');
        }

        return $v->refresh();
    }

    private function customer(array $x = []): array
    {
        return $x + ['customer' => 'Jane Doe', 'phone' => '0712 345 678', 'delivery' => 'pickup', 'via' => 'whatsapp'];
    }

    public function test_one_piece_can_be_followed_from_raw_material_to_customer(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $this->as('admin');
        $v = $this->product();
        $s = Supplier::create(['name' => 'Leather House']);
        $m = Material::create(['name' => 'Leather', 'unit' => 'sq ft', 'low_stock' => 1]);
        foreach ([[10, 1000, 'INV-1', '2026-12-01'], [10, 2000, 'INV-2', '2026-12-10']] as [$q, $c, $ref, $d]) {
            $this->post(route('admin.deliveries.store'), ['supplier' => $s->name, 'received_on' => $d, 'lines' => [['key' => "material-{$m->id}", 'qty' => $q, 'cost' => $c]], 'papers' => [['kind' => 'invoice', 'number' => $ref, 'file' => UploadedFile::fake()->image('i.jpg')]]])->assertSessionHasNoErrors();
        }
        $v->product->recipe()->create(['material_id' => $m->id, 'qty' => 2.5]);

        $this->post(route('admin.batches.store'), ['variant_id' => $v->id, 'planned' => 5])->assertSessionHasNoErrors();
        $b = Batch::first();
        $this->get(route('admin.batches.show', $b))->assertOk()->assertSee('12.5');
        $this->post(route('admin.batches.start', $b))->assertSessionHasNoErrors();
        // 12.5 sq ft: all 10 of the oldest at 100, then 2.5 at 200
        $this->assertSame(7.5, $m->refresh()->stock);
        $this->assertSame(1500.0, $b->refresh()->material_cost);

        $this->post(route('admin.batches.material', $b), ['material_id' => $m->id, 'direction' => 'less', 'qty' => 1])->assertSessionHasNoErrors();
        $this->assertSame(1300.0, $b->refresh()->material_cost);
        $this->post(route('admin.batches.material', $b), ['material_id' => $m->id, 'direction' => 'less', 'qty' => 50])->assertSessionHasErrors('stock');
        $this->assertSame(8.5, $m->refresh()->stock);

        $this->post(route('admin.batches.stage', $b), ['stage' => 'Quality check'])->assertSessionHasNoErrors();
        $this->post(route('admin.batches.finish', $b), ['good' => 4, 'rejected' => 1, 'labour_cost' => 500, 'other_cost' => 200])->assertSessionHasNoErrors();
        $this->assertSame(4.0, $v->refresh()->stock);
        $this->assertSame(500.0, $b->refresh()->unitCost());
        // Finishing twice must not double the stock
        $this->post(route('admin.batches.finish', $b), ['good' => 4, 'rejected' => 1])->assertSessionHasErrors('batch');
        $this->assertSame(4.0, $v->refresh()->stock);

        $r = $this->postJson(route('admin.pos.sell'), ['token' => bin2hex(random_bytes(20)), 'items' => [['id' => $v->id, 'qty' => 3]], 'method' => 'cash', 'cash' => 5000])->assertOk()->assertJson(['total' => 3000, 'change' => 2000]);
        $order = Order::where('number', $r['number'])->first();
        $this->assertSame(1500.0, $order->cost);
        $this->assertSame(1.0, $v->refresh()->stock);

        foreach ([$order->number, $b->code, 'INV-2'] as $q) {
            $this->get(route('admin.trace', ['q' => $q]))->assertOk()->assertSee('Leather House')->assertSee('INV-1')->assertSee($b->code)->assertSee($order->number);
        }
        $this->get(route('admin.reports'))->assertOk()->assertSee('KSh 1,500');
    }

    public function test_a_batch_cannot_start_without_enough_material_and_nothing_changes(): void
    {
        $this->as('production');
        $v = $this->product();
        $a = Material::create(['name' => 'Fabric', 'unit' => 'metres']);
        $z = Material::create(['name' => 'Zip', 'unit' => 'pieces']);
        Stock::add($a, 100, 10, 'received');
        Stock::add($z, 1, 10, 'received');
        $v->product->recipe()->createMany([['material_id' => $a->id, 'qty' => 1], ['material_id' => $z->id, 'qty' => 1]]);
        $b = Production::plan(['variant_id' => $v->id, 'planned' => 5]);
        $this->post(route('admin.batches.start', $b))->assertSessionHasErrors(['stock' => 'Not enough stock: Zip (need 5, have 1 pieces).']);
        $this->assertSame(100.0, $a->refresh()->stock);
        $this->assertSame('planned', $b->refresh()->status);
    }

    public function test_cancelling_a_batch_returns_every_material_to_its_delivery(): void
    {
        $this->as('production');
        $v = $this->product();
        $m = Material::create(['name' => 'Fabric', 'unit' => 'metres']);
        Stock::add($m, 3, 10, 'received');
        Stock::add($m, 3, 20, 'received');
        $v->product->recipe()->create(['material_id' => $m->id, 'qty' => 1]);
        $b = Production::plan(['variant_id' => $v->id, 'planned' => 5]);
        Production::start($b);
        $this->post(route('admin.batches.cancel', $b))->assertSessionHasNoErrors();
        $this->assertSame(6.0, $m->refresh()->stock);
        $this->assertSame([3.0, 3.0], Lot::orderBy('id')->pluck('remaining')->all());
    }

    public function test_pos_refuses_overselling_wrong_prices_and_double_sends(): void
    {
        $this->as('cashier');
        $v = $this->product([], 2);
        $sale = fn ($qty, $x = []) => $x + ['token' => bin2hex(random_bytes(20)), 'items' => [['id' => $v->id, 'qty' => $qty, 'price' => 1]], 'method' => 'mpesa', 'reference' => 'QWE123'];
        $this->postJson(route('admin.pos.sell'), $sale(3))->assertStatus(422);
        $this->assertSame(0, Order::count());
        $this->postJson(route('admin.pos.sell'), $sale(1, ['reference' => null]))->assertStatus(422)->assertJsonValidationErrors('reference');
        $this->postJson(route('admin.pos.sell'), $sale(1, ['method' => 'cash', 'cash' => 500]))->assertStatus(422);
        $this->assertSame(2.0, $v->refresh()->stock);
        $same = $sale(1);
        $first = $this->postJson(route('admin.pos.sell'), $same)->assertOk()->assertJson(['total' => 1000])->json('number');
        $this->assertSame($first, $this->postJson(route('admin.pos.sell'), $same)->assertOk()->json('number'));
        $this->assertSame(1, Order::count());
        $this->assertSame(1.0, $v->refresh()->stock);
        $this->get(route('admin.orders.receipt', Order::first()))->assertOk()->assertSee('QWE123');
        $this->get(route('admin.pos'))->assertOk();
    }

    public function test_an_online_order_goes_to_whatsapp_and_email(): void
    {
        Notification::fake();
        $v = $this->product(['name' => 'Basket <i>'], 5);
        $this->get(route('home'))->assertOk()->assertSee('Basket');
        $this->get(route('product', $v->product))->assertOk()->assertSee('In stock')->assertDontSee('<i>', false);
        $this->post(route('basket.add'), ['variant' => $v->id, 'qty' => 9])->assertRedirect(route('basket'));
        $this->get(route('basket'))->assertOk()->assertSee('KSh 5,000');
        $this->post(route('order.place'), $this->customer(['delivery' => 'delivery', 'email' => 'jane@t.test']))->assertSessionHasErrors('address');
        $this->post(route('order.place'), $this->customer(['delivery' => 'delivery', 'address' => 'Ngong Road', 'email' => 'jane@t.test']))->assertSessionHasNoErrors();
        $o = Order::first();
        $this->assertSame([5000.0, 'new', false], [$o->total, $o->status, $o->stock_taken]);
        $page = $this->get(route('order.thanks', $o))->assertOk()->assertSee('https://wa.me/254720339204?text=', false)->assertSee($o->number);
        $this->assertStringContainsString('5 x Basket', Orders::message($o->load('items')));
        Notification::assertSentOnDemandTimes(OrderPlaced::class, 2);
        $this->assertStringContainsString($o->number, (string) (new OrderPlaced($o, true))->toMail((object) [])->render());
        $this->get(route('basket'))->assertSee('nothing in it');
        // No guessing other people's orders
        $this->get('/order/' . $o->number)->assertNotFound();
    }

    public function test_made_to_order_waits_for_production_then_takes_the_stock(): void
    {
        $this->as('admin');
        $v = $this->product(['made_to_order' => true]);
        $o = Orders::place([$v->id => 2], ['channel' => 'online', 'via' => 'email', 'customer' => 'A', 'phone' => '0700000000']);
        $this->post(route('admin.orders.status', $o), ['status' => 'confirmed'])->assertSessionHasNoErrors();
        $this->get(route('admin.orders.show', $o))->assertOk()->assertSee('Plan a batch of 2');
        $this->post(route('admin.orders.status', $o), ['status' => 'ready'])->assertSessionHasErrors('stock');
        $this->assertSame('confirmed', $o->refresh()->status);
        $b = Production::plan(['variant_id' => $v->id, 'planned' => 2, 'order_id' => $o->id]);
        Production::start($b);
        Production::finish($b, 2, 0, 100, 0, null);
        $this->post(route('admin.orders.status', $o), ['status' => 'ready'])->assertSessionHasNoErrors();
        $this->assertSame([true, 0.0], [$o->refresh()->stock_taken, $v->refresh()->stock]);
    }

    public function test_payments_delivery_and_cancelling(): void
    {
        $this->as('admin');
        $v = $this->product([], 5);
        $o = Orders::place([$v->id => 2], ['channel' => 'online', 'via' => 'email', 'customer' => 'A', 'phone' => '0700000000']);
        $this->post(route('admin.orders.status', $o), ['status' => 'confirmed']);
        $this->assertSame(3.0, $v->refresh()->stock);
        $this->post(route('admin.orders.details', $o), ['delivery_fee' => 300, 'discount' => 100])->assertSessionHasNoErrors();
        $this->assertSame(2200.0, $o->refresh()->total);
        $this->post(route('admin.orders.pay', $o), ['method' => 'mpesa', 'amount' => 5000, 'reference' => 'X'])->assertSessionHasErrors('amount');
        $this->post(route('admin.orders.pay', $o), ['method' => 'mpesa', 'amount' => 1000, 'reference' => 'X'])->assertSessionHasNoErrors();
        $this->assertSame(1200.0, $o->refresh()->balance());
        $this->post(route('admin.orders.cancel', $o), ['why' => 'Changed mind'])->assertSessionHasNoErrors();
        $this->assertSame([5.0, 'cancelled', 0.0], [$v->refresh()->stock, $o->refresh()->status, $o->paid]);
        $this->post(route('admin.orders.cancel', $o));
        $this->assertSame(5.0, $v->refresh()->stock);
        $this->post(route('admin.orders.status', $o), ['status' => 'ready'])->assertSessionHasErrors('status');
    }

    public function test_products_are_added_and_edited_in_the_dashboard(): void
    {
        $this->as('production');
        $m = Material::create(['name' => 'Leather', 'unit' => 'sq ft']);
        $form = ['name' => 'Belt', 'price' => 1200, 'low_stock' => 2, 'published' => 1, 'variants' => [['name' => 'M'], ['name' => 'L', 'price' => 1400]], 'recipe' => [['material_id' => $m->id, 'qty' => 1.25]]];
        $this->post(route('admin.products.store'), $form + ['photos' => [UploadedFile::fake()->image('a.jpg', 80, 100)]])->assertSessionHasNoErrors();
        $p = Product::with('variants')->first();
        $this->assertFileExists(public_path($p->photos[0]));
        $this->assertSame('From KSh 1,200', $p->priceLabel());
        $this->get(route('admin.products.edit', $p))->assertOk()->assertSee('Leather');
        $this->get(route('product', $p))->assertOk()->assertSee('Sold out');
        $this->get(route('admin.products.index'))->assertOk();

        Stock::add($p->variants[0], 2, 10, 'opening');
        // A size with stock can't be dropped by accident
        $this->put(route('admin.products.update', $p), ['variants' => [['id' => $p->variants[1]->id, 'name' => 'L']]] + $form)->assertSessionHasErrors('variants');
        $photo = public_path($p->photos[0]);
        $this->put(route('admin.products.update', $p), ['variants' => $p->variants->map(fn ($v) => ['id' => $v->id, 'name' => $v->name])->all(), 'price' => 1300] + $form)->assertSessionHasNoErrors();
        $this->assertFileDoesNotExist($photo);
        $this->assertSame(1300.0, $p->refresh()->price);
        $this->post(route('admin.variants.stock', $p->variants[0]), ['change' => -1, 'reason' => 'damaged'])->assertSessionHasNoErrors();
        $this->post(route('admin.variants.stock', $p->variants[0]), ['change' => -5, 'reason' => 'damaged'])->assertSessionHasErrors('stock');
        $this->delete(route('admin.products.destroy', $p))->assertSessionHasNoErrors();
        $this->get('/product/belt')->assertNotFound();
        $this->get(route('home'))->assertDontSee('Belt');
    }

    public function test_shop_content_is_changed_from_the_dashboard(): void
    {
        $this->as('admin');
        $this->get(route('admin.content'))->assertOk();
        $this->post(route('admin.content.update'), ['hero_title' => 'New headline', 'custom_text' => ''])->assertSessionHasNoErrors();
        $this->post(route('admin.settings.update'), ['section' => 'Orders and contact', 'whatsapp' => '0712345678'])->assertSessionHasNoErrors();
        $this->get(route('home'))->assertSee('New headline')->assertSee('wa.me/254712345678');
        $this->assertSame('', Content::get('custom_text'));
        $this->post(route('admin.settings.update'), ['section' => 'Shop details', 'main_site' => 'javascript:alert(1)'])->assertSessionHasErrors('main_site');
    }

    public function test_people_only_reach_what_their_role_allows(): void
    {
        $this->get(route('admin.home'))->assertRedirect(route('admin.login'));
        $this->as('cashier');
        $this->get(route('admin.home'))->assertOk();
        $this->get(route('admin.orders'))->assertOk();
        foreach (['admin.batches', 'admin.materials', 'admin.products.index', 'admin.content', 'admin.users', 'admin.reports'] as $r) {
            $this->get(route($r))->assertForbidden();
        }
        $this->as('production');
        $this->get(route('admin.materials'))->assertOk();
        $this->get(route('admin.pos'))->assertForbidden();
        $u = $this->as('admin');
        $this->get(route('admin.users'))->assertOk();
        $this->put(route('admin.users.update', $u), ['name' => 'A', 'email' => $u->email, 'role' => 'cashier', 'active' => 1])->assertSessionHasErrors('role');
        $u->update(['active' => false]);
        $this->get(route('admin.home'))->assertRedirect(route('admin.login'));
    }

    public function test_an_editor_changes_words_and_pictures_only(): void
    {
        $v = $this->product(['name' => 'Old name'], 4);
        $p = $v->product;
        $this->as('editor');
        $this->get(route('admin.home'))->assertOk()->assertSee('Old name');
        $this->get(route('admin.content'))->assertOk()->assertSee('Headline')->assertDontSee('Email that receives every order');
        $this->post(route('admin.content.update'), ['hero_title' => 'Karibu', 'whatsapp' => '254700000000', 'production_stages' => 'x'])->assertSessionHasNoErrors();
        $this->assertSame(['Karibu', '254720339204'], [Content::get('hero_title'), Content::get('whatsapp')]);
        $this->get(route('admin.products.index'))->assertOk()->assertDontSee('Add a product');
        $this->get(route('admin.products.edit', $p))->assertOk()->assertDontSee('name="price"', false)->assertDontSee('Recipe:');
        $this->put(route('admin.products.words', $p), ['name' => 'New name', 'description' => 'Woven by hand', 'price' => 1, 'published' => 0, 'photos' => [UploadedFile::fake()->image('a.jpg')]])->assertSessionHasNoErrors();
        $p->refresh();
        $this->assertSame(['New name', 1000.0, true, 1], [$p->name, $p->price, $p->published, count($p->photos)]);
        \App\Support\Media::delete($p->photos[0]);
        $this->put(route('admin.products.update', $p), ['name' => 'X'])->assertForbidden();
        $this->post(route('admin.variants.stock', $v), ['change' => 5, 'reason' => 'count'])->assertForbidden();
        foreach (['admin.pos', 'admin.orders', 'admin.batches', 'admin.materials', 'admin.reports', 'admin.users', 'admin.products.create'] as $r) {
            $this->get(route($r))->assertForbidden();
        }
    }

    public function test_adding_from_a_card_and_saved_hearts(): void
    {
        $v = $this->product(['name' => 'Kiondo', 'old_price' => 1250], 3);
        $this->postJson(route('basket.add'), ['variant' => $v->id, 'qty' => 1])->assertOk()->assertJson(['count' => 1, 'added' => true]);
        $this->get(route('home'))->assertOk()->assertSee('-20%');
        $this->get(route('saved', ['ids' => $v->product_id . ',999,abc']))->assertOk()->assertSee('Kiondo');
        $this->get(route('saved'))->assertOk();
    }

    public function test_visitors_behind_cloudflare_are_told_apart_and_nobody_else_can_pretend(): void
    {
        \Illuminate\Support\Facades\Route::get('_ip', fn (\Illuminate\Http\Request $r) => $r->ip() . ' ' . $r->getHost());
        $seen = fn (string $from) => $this->withServerVariables(['REMOTE_ADDR' => $from])->get('_ip', ['X-Forwarded-For' => '1.1.1.1, 41.90.1.2', 'X-Forwarded-Host' => 'evil.test'])->getContent();
        $this->assertSame('41.90.1.2 localhost', $seen('104.21.57.177'));
        $this->assertSame('102.0.0.9 localhost', $seen('102.0.0.9'));
    }

    public function test_every_screen_opens_with_the_sample_data(): void
    {
        $this->seed(\Database\Seeders\DemoSeeder::class);
        // Stock on every item always equals what its lots and movements say
        foreach ([...Variant::all(), ...Material::all()] as $i) {
            $this->assertEqualsWithDelta($i->stock, Lot::whereMorphedTo('item', $i)->sum('remaining'), .001);
            $this->assertEqualsWithDelta($i->stock, Movement::whereMorphedTo('item', $i)->sum('qty'), .001);
        }
        foreach ([route('home'), route('shop', ['category' => 'bags', 'sort' => 'low']), route('shop', ['q' => 'zzz']), route('sitemap'), '/robots.txt'] as $u) {
            $this->get($u)->assertOk();
        }
        $this->actingAs(User::where('role', 'admin')->first());
        foreach (['home', 'pos', 'orders', 'products.index', 'blog', 'batches', 'materials', 'trace', 'reports', 'content', 'users', 'reports.csv'] as $r) {
            $this->get(route("admin.$r"))->assertOk();
        }
        $this->get(route('admin.products.create'), ['X-Pop' => '1'])->assertOk()->assertSee('Recipe');
        foreach (Order::all() as $o) {
            $this->get(route('admin.orders.show', $o))->assertOk();
        }
        foreach (Batch::all() as $b) {
            $this->get(route('admin.batches.show', $b))->assertOk();
        }
        foreach (Material::all() as $m) {
            $this->get(route('admin.materials.show', $m))->assertOk();
        }
        array_map('unlink', glob(public_path('uploads/products/demo-*')));
    }
}
