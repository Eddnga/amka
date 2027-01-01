<?php

namespace Tests\Feature;

use App\Models\{Delivery, InventoryItem, Lot, Material, Paper, Supplier, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DeliveryTest extends TestCase
{
    use RefreshDatabase;

    private InventoryItem $item;
    private Material $material;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->as('store');
        $this->item = InventoryItem::create(['name' => 'Needles', 'unit' => 'packets']);
        $this->material = Material::create(['name' => 'Leather', 'unit' => 'sq ft', 'low_stock' => 1]);
    }

    private function as(string $role): User
    {
        $u = User::create(['name' => ucfirst($role), 'email' => uniqid() . '@t.test', 'password' => 'long-password', 'role' => $role]);
        $this->actingAs($u);

        return $u;
    }

    private function pdf(string $name = 'note.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
    }

    private function send(array $x = [])
    {
        return $this->post(route('admin.deliveries.store'), $x + ['supplier' => 'Sample House', 'received_on' => today()->toDateString(),
            'lines' => [['key' => "item-{$this->item->id}", 'qty' => 4, 'cost' => 600], ['key' => "material-{$this->material->id}", 'qty' => 10, 'cost' => 1500]],
            'papers' => [['kind' => 'note', 'number' => 'DN-7', 'file' => $this->pdf()], ['kind' => 'invoice', 'number' => 'INV-7', 'file' => UploadedFile::fake()->image('i.jpg', 300, 400)]]], ['Accept' => 'application/json']);
    }

    public function test_one_delivery_brings_in_items_and_materials_with_their_papers(): void
    {
        $token = str_repeat('ab', 20);
        $go = $this->send(['token' => $token])->assertOk()->json('go');
        $this->assertSame($go, $this->send(['token' => $token])->assertOk()->json('go'));    // sent twice, saved once
        $d = Delivery::sole();
        $this->assertSame([4.0, 150.0, 10.0], [$this->item->refresh()->quantity, $this->item->unit_cost, $this->material->refresh()->stock]);
        $this->assertSame([150.0, $d->id], [Lot::sole()->unit_cost, Lot::sole()->delivery_id]);
        $this->assertSame(['Delivery note DN-7', 'Invoice INV-7'], $d->papers->map->label()->all());
        Storage::disk('local')->assertExists($d->papers[0]->file);
        $this->get($go)->assertOk()->assertSee('DN-7')->assertSee('Needles')->assertSee('Leather')->assertSee('2,100');
        $this->get(route('admin.deliveries', ['q' => 'INV-7']))->assertOk()->assertSee($d->number);
        $this->get(route('admin.deliveries', ['missing' => 1]))->assertDontSee($d->number);
        $this->get(route('admin.materials.show', $this->material))->assertOk()->assertSee($d->number);
        $this->get(route('admin.inventory.item', $this->item))->assertOk()->assertSee($d->number);

        // The same supplier typed another way is the same supplier
        $this->send(['supplier' => ' sample  house', 'papers' => []])->assertOk();
        $this->assertSame([1, 2], [Supplier::count(), Delivery::count()]);
        $this->get(route('admin.deliveries', ['missing' => 1]))->assertSee('DEL-0002');
        $this->post(route('admin.deliveries.addpaper', 'DEL-0002'), ['kind' => 'receipt', 'file' => $this->pdf()])->assertSessionHasNoErrors();
        $this->assertCount(3, Paper::all());
    }

    public function test_a_bad_delivery_saves_nothing(): void
    {
        // A web page dressed up as a PDF (a real file, so its contents are looked at)
        file_put_contents($path = tempnam(sys_get_temp_dir(), 'amka'), '<html><script>alert(1)</script></html>');
        $page = new UploadedFile($path, 'invoice.pdf', 'application/pdf', null, true);
        $this->send(['papers' => [['kind' => 'invoice', 'file' => $page]]])->assertStatus(422);
        $this->send(['lines' => [['key' => "material-{$this->material->id}", 'qty' => 1]]])->assertStatus(422)->assertJsonValidationErrors('lines');
        $this->send(['lines' => [['key' => 'item-999', 'qty' => 1]]])->assertStatus(422);
        $this->send(['lines' => []])->assertStatus(422);
        $this->assertSame([0, 0, 0.0], [Delivery::count(), Supplier::count(), $this->item->refresh()->quantity]);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_only_the_store_team_opens_papers_and_only_an_admin_removes_them(): void
    {
        $this->send()->assertOk();
        $p = Paper::first();
        $this->get(route('admin.deliveries.paper', $p))->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->delete(route('admin.deliveries.unpaper', $p))->assertForbidden();
        foreach (['cashier', 'editor'] as $r) {
            $this->as($r);
            $this->get(route('admin.deliveries.paper', $p))->assertForbidden();
            $this->get(route('admin.deliveries'))->assertForbidden();
            $this->send()->assertForbidden();
        }
        auth()->logout();
        $this->get(route('admin.deliveries.paper', $p))->assertRedirect();
        $this->as('admin');
        $this->delete(route('admin.deliveries.unpaper', $p))->assertRedirect();
        Storage::disk('local')->assertMissing($p->file);
    }
}
