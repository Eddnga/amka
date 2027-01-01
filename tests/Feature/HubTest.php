<?php

namespace Tests\Feature;

use App\Models\{Designer, HubCharge, HubGood, HubPayment, HubPlan, HubStay, HubVisit, Material, User};
use App\Support\{Hub, Stock};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HubTest extends TestCase
{
    use RefreshDatabase;

    private Designer $d;
    private array $plan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-31 10:00');
        $this->as('admin');
        $this->d = Designer::create(['name' => 'Wanja']);
        foreach (['day' => 500, 'month' => 8000, 'year' => 80000] as $p => $price) {
            $this->plan[$p] = HubPlan::create(['name' => ucfirst($p), 'period' => $p, 'price' => $price]);
        }
    }

    private function as(string $role): void
    {
        $this->actingAs(User::create(['name' => $role, 'email' => uniqid() . '@t.test', 'password' => 'long-password', 'role' => $role]));
    }

    private function go(string $route, $on, array $data = []) { return $this->post(route("admin.hub.{$route}", $on), $data); }

    public function test_a_day_is_charged_once_and_a_month_covers_its_days(): void
    {
        $this->as('cashier');
        $this->go('in', $this->d)->assertSessionHasErrors('plan');
        $this->go('in', $this->d, ['plan_id' => $this->plan['month']->id])->assertSessionHasErrors('plan');
        $this->go('in', $this->d, ['plan_id' => $this->plan['day']->id, 'paid' => 200, 'method' => 'cash'])->assertSessionHasNoErrors();
        $this->go('in', $this->d, ['plan_id' => $this->plan['day']->id])->assertSessionHasErrors('designer');       // already in
        $this->assertSame(300.0, $this->d->owes());
        // Lunch: out and back in, still one charge
        $this->go('out', HubVisit::first())->assertSessionHasNoErrors();
        $this->go('in', $this->d, ['plan_id' => $this->plan['day']->id])->assertSessionHasNoErrors();
        $this->assertSame([1, 2], [HubCharge::count(), HubVisit::count()]);

        // A month from 31 January ends on 27 February
        $this->go('book', $this->d, ['plan_id' => $this->plan['month']->id, 'starts_on' => '2027-01-31', 'paid' => 8000, 'method' => 'mpesa', 'reference' => 'X1'])->assertSessionHasNoErrors();
        $this->assertSame('2027-02-27', HubStay::first()->ends_on->toDateString());
        $this->assertSame(-200.0, $this->d->owes());                  // today's 500 came off: the month covers it
        $this->go('book', $this->d, ['plan_id' => $this->plan['year']->id, 'starts_on' => '2027-02-27'])->assertSessionHasErrors('starts_on');
        $this->go('book', $this->d, ['plan_id' => $this->plan['day']->id, 'starts_on' => '2027-03-01'])->assertSessionHasErrors('plan');

        $this->travelTo('2027-02-27 09:00');
        $this->go('in', $this->d)->assertSessionHasNoErrors();        // the last day is still covered
        $this->travelTo('2027-02-28 09:00');
        $this->go('in', $this->d)->assertSessionHasErrors('plan');    // yesterday's forgotten check-out does not block, but the day is charged
        $this->go('in', $this->d, ['plan_id' => $this->plan['day']->id])->assertSessionHasNoErrors();
        $this->assertSame(300.0, $this->d->owes());

        // A new price leaves old charges alone
        $this->as('admin');
        $this->go('plan', $this->plan['day'], ['name' => 'Day', 'period' => 'day', 'price' => 900, 'active' => 1])->assertSessionHasNoErrors();
        $this->assertSame(300.0, $this->d->owes());
    }

    public function test_the_same_form_sent_twice_counts_once(): void
    {
        $t = ['token' => str_repeat('ab', 20)];
        foreach ([1, 2] as $i) {
            $this->go('pay', $this->d, $t + ['paid' => 1000, 'method' => 'cash'])->assertSessionHasNoErrors();
        }
        $this->assertSame([1, -1000.0], [HubPayment::count(), $this->d->owes()]);
        $this->assertMatchesRegularExpression('/^HUB-\d{4}$/', HubPayment::first()->number);
    }

    public function test_amkas_material_leaves_stock_goes_on_the_bill_and_can_come_back(): void
    {
        $m = Material::create(['name' => 'Kitenge', 'unit' => 'metres', 'low_stock' => 1]);
        Stock::add($m, 2, 100, 'received');
        Stock::add($m, 10, 200, 'received');
        $this->as('store');
        $this->go('give', $this->d, ['material_id' => $m->id, 'qty' => 20])->assertSessionHasErrors();
        $this->assertSame([0, 12.0], [HubCharge::count(), $m->refresh()->stock]);

        $this->go('give', $this->d, ['material_id' => $m->id, 'qty' => 4, 'price' => 300])->assertSessionHasNoErrors();
        $c = HubCharge::sole();
        $this->assertSame([1200.0, 600.0, 8.0], [$c->amount, $c->cost, $m->refresh()->stock]);      // 2 at 100 and 2 at 200
        $this->go('back', $c, ['qty' => 5])->assertSessionHasErrors('qty');
        $this->go('back', $c, ['qty' => 1.5])->assertSessionHasNoErrors();
        $c->refresh();
        $this->assertSame([2.5, 750.0, 300.0, 9.5], [$c->qty, $c->amount, $c->cost, $m->refresh()->stock]);
        $this->assertEquals(9.5, $m->lots()->sum('remaining'));
        $this->get(route('admin.materials.show', $m))->assertOk()->assertSee('Used by a hub designer')->assertSee('Wanja');

        $this->as('admin');
        $this->go('uncharge', $c)->assertSessionHasNoErrors();
        $this->assertSame([12.0, 0.0], [$m->refresh()->stock, $this->d->owes()]);
        $this->go('back', $c, ['qty' => 1])->assertSessionHasErrors('qty');
        // Without a price: the average cost now (2 x 100 + 10 x 200) / 12, plus 20%
        $this->assertSame(220.0, Hub::suggested($m->id));
        $this->go('give', $this->d, ['material_id' => $m->id, 'qty' => 1])->assertSessionHasNoErrors();
        $this->assertSame(220.0, $this->d->owes());
    }

    public function test_their_own_material_is_counted_apart(): void
    {
        $this->as('production');
        $this->go('bring', $this->d, ['name' => 'Silk', 'unit' => 'metres', 'qty' => 5])->assertSessionHasNoErrors();
        $this->go('bring', $this->d, ['name' => ' silk', 'unit' => 'metres', 'qty' => 1.5])->assertSessionHasNoErrors();
        $g = HubGood::sole();
        $this->go('good', $g, ['reason' => 'used', 'qty' => 4])->assertSessionHasNoErrors();
        $this->go('good', $g, ['reason' => 'home', 'qty' => 3])->assertSessionHasErrors('qty');
        $this->go('good', $g, ['reason' => 'home', 'qty' => 2.5])->assertSessionHasNoErrors();
        $this->assertSame([0.0, 0.0, 0, 4], [$g->refresh()->qty, $this->d->owes(), Material::count(), $g->moves()->count()]);
    }

    public function test_cancelling_a_booking_and_a_payment(): void
    {
        $this->go('book', $this->d, ['plan_id' => $this->plan['year']->id, 'starts_on' => '2027-02-01', 'paid' => 80000, 'method' => 'bank']);
        $this->assertSame(['2028-01-31', 0.0], [HubStay::first()->ends_on->toDateString(), $this->d->owes()]);
        $this->go('uncharge', HubCharge::first());
        $this->assertSame('Cancelled', HubStay::first()->state());
        $this->assertSame(-80000.0, $this->d->owes());
        $this->go('unpay', HubPayment::first());
        $this->assertSame(0.0, $this->d->owes());
        $this->go('book', $this->d, ['plan_id' => $this->plan['month']->id, 'starts_on' => '2027-02-01'])->assertSessionHasNoErrors();
    }

    public function test_screens_money_and_who_may_do_what(): void
    {
        $this->go('in', $this->d, ['plan_id' => $this->plan['day']->id, 'paid' => 500, 'method' => 'cash']);
        $this->go('book', $this->d, ['plan_id' => $this->plan['month']->id, 'starts_on' => '2027-01-31']);
        foreach ([route('admin.hub'), route('admin.hub', ['tab' => 'designers']), route('admin.hub', ['tab' => 'prices']), route('admin.hub.designer', $this->d), route('admin.home')] as $u) {
            $this->get($u)->assertOk();
        }
        $this->get(route('admin.hub.statement', $this->d))->assertOk()->assertSee('Still to pay')->assertSee('8,000');
        $this->get(route('admin.hub.statement', [$this->d, 'from' => '2027-02-01', 'to' => '2027-02-10']))->assertOk()->assertSee('7,500');
        $this->get(route('admin.reports', ['from' => '2027-01-01', 'to' => '2027-01-31']))->assertOk()->assertSee('Days, months and years charged')->assertSee('8,000');

        foreach (['production', 'store'] as $r) {
            $this->as($r);
            $this->get(route('admin.hub.designer', $this->d))->assertOk()->assertDontSee('Record a payment');
            $this->go('pay', $this->d, ['paid' => 1, 'method' => 'cash'])->assertForbidden();
            $this->go('book', $this->d)->assertForbidden();
        }
        $this->as('cashier');
        $this->go('uncharge', HubCharge::first())->assertForbidden();
        $this->go('unpay', HubPayment::first())->assertForbidden();
        $this->go('plan', $this->plan['day'], ['name' => 'x', 'period' => 'day', 'price' => 1])->assertForbidden();
        $this->as('editor');
        $this->get(route('admin.hub'))->assertForbidden();
        $this->get(route('admin.hub.statement', $this->d))->assertForbidden();
    }

    public function test_the_page_for_young_designers_shows_the_real_prices_and_can_be_hidden(): void
    {
        auth()->logout();
        HubPlan::create(['name' => 'Old price', 'period' => 'day', 'price' => 123, 'active' => false]);
        $this->get(route('hub'))->assertOk()->assertSeeInOrder(['KSh 500', 'KSh 8,000', 'KSh 80,000'])->assertDontSee('Old price')->assertSee('wa.me');
        $this->get('/')->assertSee(route('hub'));
        $this->get('sitemap.xml')->assertSee(route('hub'));
        HubPlan::query()->delete();
        $this->get(route('hub'))->assertOk()->assertSee('Message us for the prices');
        \App\Support\Content::set(['hubpage_title' => '']);
        $this->get(route('hub'))->assertNotFound();
        $this->get('/')->assertOk()->assertDontSee(route('hub'));
    }
}
