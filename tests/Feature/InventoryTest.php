<?php

namespace Tests\Feature;

use App\Models\{InventoryItem, InventoryMovement, InventoryRequest, InventorySlip, User};
use App\Support\Inventory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    private function as(string $role): User
    {
        $u = User::create(['name' => ucfirst($role), 'email' => uniqid() . '@t.test', 'password' => 'long-password', 'role' => $role]);
        $this->actingAs($u);

        return $u;
    }

    private function item(array $data = [], float $qty = 10): InventoryItem
    {
        $i = InventoryItem::create($data + ['name' => 'Scissors', 'unit' => 'pcs', 'returnable' => true]);
        Inventory::receive($i, $qty);

        return $i->refresh();
    }

    private function log(string $way, array $who, array $lines)
    {
        return $this->postJson(route('admin.inventory.log'), $who + ['direction' => $way, 'lines' => $lines]);
    }

    public function test_items_are_added_received_and_counted_and_every_change_is_kept(): void
    {
        $this->as('store');
        $this->post(route('admin.inventory.store'), ['name' => 'Needles', 'code' => 'N1', 'unit' => 'packets', 'quantity' => 5, 'low_level' => 4])->assertSessionHasNoErrors();
        $this->post(route('admin.inventory.store'), ['name' => 'Other', 'code' => 'N1', 'unit' => 'pcs'])->assertSessionHasErrors('code');
        $i = InventoryItem::first();
        $this->post(route('admin.deliveries.store'), ['received_on' => today()->toDateString(), 'lines' => [['key' => "item-{$i->id}", 'qty' => 2.5]]])->assertSessionHasNoErrors();
        $this->post(route('admin.inventory.count', $i), ['counted' => 3])->assertSessionHasErrors('why');
        $this->post(route('admin.inventory.count', $i), ['counted' => 3, 'why' => 'Lost'])->assertSessionHasNoErrors();
        $this->post(route('admin.inventory.count', $i), ['counted' => 3, 'why' => 'Again'])->assertSessionHasErrors('counted');
        $this->assertSame(3.0, $i->refresh()->quantity);
        $this->assertSame([5.0, 7.5, 3.0], InventoryMovement::orderBy('id')->pluck('balance')->all());
        // Editing cannot change the quantity
        $this->put(route('admin.inventory.update', $i), ['name' => 'Needles', 'unit' => 'packets', 'quantity' => 99, 'active' => 1])->assertSessionHasNoErrors();
        $this->assertSame(3.0, $i->refresh()->quantity);
    }

    public function test_the_desk_logs_what_goes_out_and_comes_back(): void
    {
        $this->as('store');
        $a = $this->item();
        $b = $this->item(['name' => 'Gift bags', 'returnable' => false], 50);
        $this->log('out', ['name' => 'Mary  Njeri', 'phone' => '0700', 'signature' => self::PNG], [['id' => $a->id, 'qty' => 3, 'due' => today()->addDay()->toDateString()], ['id' => $b->id, 'qty' => 20]])->assertOk();
        $this->assertSame([7.0, 30.0], [$a->refresh()->quantity, $b->refresh()->quantity]);
        $slip = InventorySlip::first();
        $this->assertSame('Mary Njeri', $slip->name);
        $this->get(route('admin.inventory.slip', $slip))->assertOk()->assertSee('Mary Njeri')->assertSee('Scissors');
        // Only what must come back is listed as out
        $this->assertSame([3.0], Inventory::out()->pluck('qty')->all());

        $this->log('back', ['name' => 'mary njeri'], [['id' => $a->id, 'qty' => 4]])->assertStatus(422);
        $this->log('back', ['name' => 'mary njeri'], [['id' => $a->id, 'qty' => 2]])->assertOk();
        $this->assertSame(9.0, $a->refresh()->quantity);
        $this->assertSame([1.0], Inventory::out()->pluck('qty')->all());
        $this->travel(3)->days();
        $this->assertTrue(Inventory::out()->first()['late']);
        $this->get(route('admin.home'))->assertOk()->assertSee('Mary Njeri');
        // Still out, so it cannot be turned into something that never comes back
        $this->put(route('admin.inventory.update', $a), ['name' => 'Scissors', 'unit' => 'pcs', 'active' => 1])->assertSessionHasErrors('returnable');
        $this->log('back', ['name' => 'Mary Njeri'], [['id' => $a->id, 'qty' => 1]])->assertOk();
        $this->assertCount(0, Inventory::out());
    }

    public function test_the_same_visit_sent_twice_is_counted_once(): void
    {
        $this->as('store');
        $a = $this->item();
        $who = ['name' => 'Ann', 'token' => str_repeat('a1', 20)];
        $this->log('out', $who, [['id' => $a->id, 'qty' => 99]])->assertStatus(422);
        $first = $this->log('out', $who, [['id' => $a->id, 'qty' => 2]])->assertOk()->json('go');
        $this->assertSame($first, $this->log('out', $who, [['id' => $a->id, 'qty' => 2]])->assertOk()->json('go'));
        $this->assertSame([8.0, 1], [$a->refresh()->quantity, InventorySlip::count()]);
    }

    public function test_a_failed_visit_changes_nothing(): void
    {
        $this->as('store');
        $a = $this->item();
        $b = $this->item(['name' => 'Tape'], 1);
        $this->log('out', ['name' => 'Ann'], [['id' => $a->id, 'qty' => 2], ['id' => $b->id, 'qty' => 2]])->assertStatus(422);
        $this->log('out', ['name' => 'Ann', 'signature' => 'data:image/png;base64,PHN2Zz4='], [['id' => $a->id, 'qty' => 2]])->assertStatus(422)->assertJsonValidationErrors('signature');
        $this->log('out', [], [['id' => $a->id, 'qty' => 2]])->assertStatus(422);
        $this->assertSame([10.0, 1.0, 0], [$a->refresh()->quantity, $b->refresh()->quantity, InventorySlip::count()]);
    }

    public function test_the_team_asks_and_the_store_answers_once(): void
    {
        $keeper = $this->as('store');
        $i = $this->item();
        $cashier = $this->as('cashier');
        $this->get(route('admin.inventory'))->assertOk()->assertSee('Ask for it')->assertDontSee('Give out');
        foreach ([2, 1] as $q) {
            $this->post(route('admin.inventory.ask', $i), ['qty' => $q, 'reason' => 'For the market'])->assertSessionHasNoErrors();
        }
        [$one, $two] = InventoryRequest::orderBy('id')->get()->all();
        $this->post(route('admin.inventory.give', $one))->assertForbidden();

        $this->actingAs($keeper)->get(route('admin.inventory', ['tab' => 'requests']))->assertOk()->assertSee('For the market');
        $this->post(route('admin.inventory.cancel', $one))->assertForbidden();
        $this->post(route('admin.inventory.give', $one), ['due' => today()->addDay()->toDateString()])->assertSessionHasNoErrors();
        $this->post(route('admin.inventory.give', $one))->assertSessionHasErrors('request');
        $this->assertSame(8.0, $i->refresh()->quantity);
        $this->post(route('admin.inventory.decline', $two))->assertSessionHasErrors('reply');
        $this->post(route('admin.inventory.decline', $two), ['reply' => 'Share the first ones'])->assertSessionHasNoErrors();

        $this->actingAs($cashier)->get(route('admin.inventory', ['tab' => 'mine']))->assertOk()->assertSee('Scissors');
        $this->get(route('admin.inventory', ['tab' => 'requests']))->assertSee('Share the first ones');
        $this->get(route('admin.inventory.slip', InventorySlip::first()))->assertOk();
    }

    public function test_giving_more_than_there_is_leaves_the_request_waiting(): void
    {
        $this->as('store');
        $i = $this->item([], 1);
        $r = InventoryRequest::create(['item_id' => $i->id, 'quantity' => 5, 'user_id' => auth()->id()]);
        $this->post(route('admin.inventory.give', $r))->assertSessionHasErrors('lines');
        $this->assertSame(['waiting', 1.0, 0], [$r->refresh()->status, $i->refresh()->quantity, InventorySlip::count()]);
    }

    public function test_each_role_reaches_only_its_part(): void
    {
        $this->as('store');
        $i = $this->item();
        foreach (['items', 'requests', 'out', 'history', 'mine'] as $t) {
            $this->get(route('admin.inventory', ['tab' => $t]))->assertOk();
        }
        foreach (['admin.home', 'admin.materials'] as $r) {
            $this->get(route($r))->assertOk();
        }
        // Forms open as pop-ups; their plain address goes to the list, which opens the pop-up
        foreach (['admin.inventory.desk' => 'admin.inventory', 'admin.deliveries.create' => 'admin.deliveries'] as $r => $list) {
            $this->get(route($r), ['X-Pop' => '1'])->assertOk()->assertDontSee('<html', false);
            $this->get(route($r))->assertRedirect(route($list));
            $this->get(route($list))->assertSee('data-pop-now');
        }
        $this->get(route('admin.inventory.item', $i))->assertOk();
        foreach (['admin.pos', 'admin.batches', 'admin.products.index', 'admin.reports', 'admin.users'] as $r) {
            $this->get(route($r))->assertForbidden();
        }
        $this->log('out', ['name' => 'Ann'], [['id' => $i->id, 'qty' => 1]])->assertOk();
        foreach (['cashier', 'editor'] as $role) {
            $this->as($role);
            $this->get(route('admin.inventory'))->assertOk();
            $this->get(route('admin.inventory.desk'))->assertForbidden();
            $this->get(route('admin.inventory.item', $i))->assertForbidden();
            $this->get(route('admin.inventory.slip', InventorySlip::first()))->assertForbidden();
            $this->log('out', ['name' => 'Me'], [['id' => $i->id, 'qty' => 1]])->assertForbidden();
        }
    }

    public function test_sqlite_never_needs_a_temp_folder(): void
    {
        if (\DB::getDriverName() !== 'sqlite') {
            $this->markTestSkipped('Only for SQLite.');
        }
        $this->assertSame(2, (int) \DB::selectOne('pragma temp_store')->temp_store);   // 2 = memory
    }
}
