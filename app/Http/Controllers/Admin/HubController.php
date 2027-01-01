<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Designer, HubCharge, HubGood, HubPayment, HubPlan, HubStay, HubVisit, Material, Payment};
use App\Support\{Hub, Inventory, Once, Pop};
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class HubController extends Controller
{
    public function index(Request $request)
    {
        $tabs = ['today' => 'Here today', 'designers' => 'Designers'] + (auth()->user()->can_do() ? ['prices' => 'Prices'] : []);
        $tab = isset($tabs[$request->query('tab')]) ? $request->query('tab') : 'today';
        $q = trim((string) $request->query('q'));
        $all = Designer::withOwes()->with('stays')->orderByDesc('active')->orderBy('name')->get();
        $here = HubVisit::whereDate('day', today())->whereNull('out_at')->pluck('id', 'designer_id');

        return view('admin.hub', [
            'tabs' => $tabs, 'tab' => $tab, 'q' => $q, 'here' => $here, 'people' => $all->where('active', true),
            'designers' => $all->filter(fn ($d) => $q === '' || str_contains(mb_strtolower("{$d->name} {$d->phone} {$d->craft}"), mb_strtolower($q))),
            'visits' => HubVisit::with('designer')->whereDate('day', today())->orderByRaw('out_at is not null')->latest('in_at')->get(),
            'plans' => HubPlan::orderByDesc('active')->orderByRaw("case period when 'day' then 0 when 'month' then 1 else 2 end")->orderBy('price')->get(),
            'sum' => ['here' => $here->count(), 'booked' => $all->filter(fn ($d) => $d->stayOn(today()))->count(), 'owed' => $all->sum(fn ($d) => max(0, $d->owes())),
                'got' => HubPayment::whereNull('cancelled_at')->where('created_at', '>=', now()->startOfMonth())->sum('amount')],
        ]);
    }

    public function show(Designer $designer)
    {
        $designer->load('stays');

        return view('admin.designer', [
            'd' => $designer, 'owes' => $designer->owes(), 'stay' => $designer->stayOn(today()), 'last' => $last = $designer->lastStay(),
            'next' => $last && $last->ends_on->gte(today()) ? $last->ends_on->copy()->addDay() : today(),
            'here' => $designer->visits()->whereDate('day', today())->whereNull('out_at')->first(),
            'charges' => $designer->charges()->with('user', 'material')->latest('id')->limit(100)->get(), 'payments' => $designer->payments()->with('user')->latest('id')->limit(100)->get(),
            'goods' => $designer->goods()->with(['moves' => fn ($q) => $q->latest('id')->limit(5), 'moves.user'])->orderBy('name')->get(),
            'visits' => $designer->visits()->latest('in_at')->limit(15)->get(), 'days' => $designer->visits()->where('day', '>=', now()->startOfMonth())->distinct()->count('day'),
            'tools' => Inventory::out(Inventory::holder(null, $designer->name)),
            'plans' => HubPlan::where('active', true)->orderBy('price')->get(), 'materials' => Material::where('stock', '>', 0)->orderBy('name')->get(), 'prices' => Hub::suggested(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->data($request);
        $id = Once::run($this->token($request), fn () => Designer::create($data)->id);

        return $this->done($id, 'Designer added.');
    }

    public function update(Request $request, Designer $designer)
    {
        $designer->update($this->data($request) + ['active' => $request->boolean('active')]);

        return $this->done($designer->id, 'Saved.');
    }

    /* Coming and going */

    public function checkIn(Request $request, Designer $designer)
    {
        $d = $request->validate(['plan_id' => ['nullable', 'integer'], 'from_list' => ['nullable']] + $this->payRules(false));
        $charged = Once::run($this->token($request), function () use ($d, $designer) {
            $c = Hub::checkIn($designer, HubPlan::find($d['plan_id'] ?? null))['charge'];
            $this->payNow($designer, $d);

            return $c?->amount ?? 0;
        });
        $say = "{$designer->name} is in." . ($charged > 0 ? ' ' . money($charged) . ' charged for today.' : ' Nothing to charge for today.');

        return $request->boolean('from_list') ? Pop::saved(route('admin.hub'), $say) : $this->done($designer->id, $say);
    }

    public function checkOut(HubVisit $visit)
    {
        HubVisit::whereKey($visit->id)->whereNull('out_at')->update(['out_at' => now()]);

        return back()->with('status', "{$visit->designer->name} has left for today.");
    }

    public function book(Request $request, Designer $designer)
    {
        $d = $request->validate(['plan_id' => ['required', 'exists:hub_plans,id'], 'starts_on' => ['required', 'date', 'after:-1 year', 'before:+1 year']] + $this->payRules(false), ['plan_id.required' => 'Choose a price.']);
        $until = Once::run($this->token($request), function () use ($d, $designer) {
            $s = Hub::book($designer, HubPlan::find($d['plan_id']), Carbon::parse($d['starts_on']));
            $this->payNow($designer, $d);

            return $s->ends_on->format('j M Y');
        });

        return $this->done($designer->id, "Booked until {$until}.");
    }

    /* Money */

    public function pay(Request $request, Designer $designer)
    {
        $d = $request->validate($this->payRules(true));
        Once::run($this->token($request), fn () => Hub::pay($designer, (float) $d['paid'], $d['method'], $d['reference'] ?? null)->number);

        return $this->done($designer->id, money($d['paid']) . ' received.');
    }

    public function charge(Request $request, Designer $designer)
    {
        $d = $request->validate(['what' => ['required', 'string', 'max:200'], 'amount' => ['required', 'numeric', 'gt:0', 'max:9999999']]);
        Once::run($this->token($request), fn () => Hub::charge($designer, 'other', $d['what'], (float) $d['amount'])->id);

        return $this->done($designer->id, 'Added to the bill.');
    }

    public function cancelCharge(HubCharge $charge)
    {
        Hub::cancelCharge($charge);

        return back()->with('status', 'Taken off the bill.');
    }

    public function cancelPayment(HubPayment $payment)
    {
        $payment->update(['cancelled_at' => $payment->cancelled_at ?? now()]);

        return back()->with('status', "Payment {$payment->number} cancelled.");
    }

    /* Material */

    public function give(Request $request, Designer $designer)
    {
        $d = $request->validate(['material_id' => ['required', 'exists:materials,id'], 'qty' => ['required', 'numeric', 'gt:0', 'max:999999'], 'price' => ['nullable', 'numeric', 'min:0', 'max:9999999']], ['material_id.required' => 'Choose the material.']);
        Once::run($this->token($request), fn () => Hub::giveMaterial($designer, Material::findOrFail($d['material_id']), (float) $d['qty'], isset($d['price']) ? (float) $d['price'] : null)->id);

        return $this->done($designer->id, 'Given out and added to the bill.');
    }

    public function back(Request $request, HubCharge $charge)
    {
        $d = $request->validate(['qty' => ['required', 'numeric', 'gt:0', 'max:999999']]);
        Once::run($this->token($request), function () use ($charge, $d) {
            Hub::materialBack($charge, (float) $d['qty']);

            return 1;
        });

        return $this->done($charge->designer_id, 'Back in the store, and off the bill.');
    }

    public function bring(Request $request, Designer $designer)
    {
        $d = $request->validate(['name' => ['required', 'string', 'max:160'], 'unit' => ['required', Rule::in(Material::UNITS)], 'qty' => ['required', 'numeric', 'gt:0', 'max:999999'], 'note' => ['nullable', 'string', 'max:300']]);
        Once::run($this->token($request), function () use ($designer, $d) {
            $g = $designer->goods()->whereRaw('lower(name) = ?', [mb_strtolower(trim($d['name']))])->where('unit', $d['unit'])->first() ?? $designer->goods()->create(['name' => trim($d['name']), 'unit' => $d['unit']]);
            Hub::good($g, 'brought', (float) $d['qty'], $d['note'] ?? null);

            return $g->id;
        });

        return $this->done($designer->id, 'Written down.');
    }

    public function good(Request $request, HubGood $good)
    {
        $d = $request->validate(['reason' => ['required', Rule::in(array_keys(HubGood::REASONS))], 'qty' => ['required', 'numeric', 'gt:0', 'max:999999'], 'note' => ['nullable', 'string', 'max:300']]);
        Once::run($this->token($request), function () use ($good, $d) {
            Hub::good($good, $d['reason'], (float) $d['qty'], $d['note'] ?? null);

            return 1;
        });

        return $this->done($good->designer_id, 'Written down.');
    }

    /** To print or save as PDF and give to the designer */
    public function statement(Request $request, Designer $designer)
    {
        $d = $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date']]);
        $from = Carbon::parse($d['from'] ?? now()->startOfMonth())->startOfDay();
        $to = Carbon::parse($d['to'] ?? now())->endOfDay();
        $lines = $designer->charges()->whereNull('cancelled_at')->with('material')->get()->toBase()->map(fn ($c) => ['at' => $c->charged_on, 'what' => $c->what . ($c->qty ? ', ' . qty($c->qty) . ' ' . $c->material?->unit . ' at ' . money($c->unit_price) : ''), 'plus' => $c->amount, 'minus' => 0])
            ->concat($designer->payments()->whereNull('cancelled_at')->get()->map(fn ($p) => ['at' => $p->created_at, 'what' => "Paid, {$p->number}, " . Payment::METHODS[$p->method] . ($p->reference ? " {$p->reference}" : ''), 'plus' => 0, 'minus' => $p->amount]))->sortBy('at')->values();

        return view('admin.hub-statement', ['d' => $designer, 'from' => $from, 'to' => $to, 'before' => $lines->filter(fn ($l) => $l['at']->lt($from))->sum(fn ($l) => $l['plus'] - $l['minus']),
            'lines' => $lines->filter(fn ($l) => $l['at']->between($from, $to))]);
    }

    /* Prices, for admins */

    public function savePlan(Request $request, ?HubPlan $plan = null)
    {
        $d = $request->validate(['name' => ['required', 'string', 'max:80'], 'period' => ['required', Rule::in(array_keys(HubPlan::PERIODS))], 'price' => ['required', 'numeric', 'min:0', 'max:9999999']]);
        $plan?->exists ? $plan->update($d + ['active' => $request->boolean('active')]) : Once::run($this->token($request), fn () => HubPlan::create($d)->id);

        return Pop::saved(route('admin.hub', ['tab' => 'prices']), 'Price saved. Bookings already made keep their old price.');
    }

    private function done(int $id, string $say) { return Pop::saved(route('admin.hub.designer', $id), $say); }

    private function token(Request $request): ?string { return $request->validate(['token' => ['nullable', 'regex:/^[a-f0-9]{40}$/']])['token'] ?? null; }

    private function data(Request $request): array
    {
        return $request->validate(['name' => ['required', 'string', 'max:120'], 'phone' => ['nullable', 'string', 'max:40'], 'email' => ['nullable', 'email', 'max:160'], 'craft' => ['nullable', 'string', 'max:120'], 'notes' => ['nullable', 'string', 'max:1000']]);
    }

    private function payRules(bool $must): array
    {
        return ['paid' => [$must ? 'required' : 'nullable', 'numeric', $must ? 'gt:0' : 'min:0', 'max:9999999'], 'method' => [$must ? 'required' : 'nullable', 'required_with:paid', Rule::in(array_keys(Payment::METHODS))], 'reference' => ['nullable', 'string', 'max:80']];
    }

    /** Money given at the same moment. Only people who handle money can record it. */
    private function payNow(Designer $designer, array $d): void
    {
        if (($d['paid'] ?? 0) > 0 && auth()->user()->can_do('cashier')) {
            Hub::pay($designer, (float) $d['paid'], $d['method'], $d['reference'] ?? null);
        }
    }
}
