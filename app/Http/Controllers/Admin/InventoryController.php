<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{InventoryItem, InventoryMovement, InventoryRequest, InventorySlip, User};
use App\Support\Inventory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Cache, DB};
use Illuminate\Validation\{Rule, ValidationException};

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $store = Inventory::runsStore();
        $tabs = $store
            ? ['items' => 'Items', 'requests' => 'Requests', 'out' => 'Out with people', 'history' => 'History', 'mine' => 'What I have']
            : ['items' => 'Items', 'mine' => 'What I have', 'requests' => 'My requests'];
        $tab = isset($tabs[$request->query('tab')]) ? $request->query('tab') : 'items';
        $q = trim((string) $request->query('q'));
        $out = $store ? Inventory::out() : collect();
        $asks = InventoryRequest::query()->when(! $store, fn ($w) => $w->where('user_id', auth()->id()));

        return view('admin.inventory', [
            'store' => $store, 'tabs' => $tabs, 'tab' => $tab, 'q' => $q,
            'items' => $tab === 'items' ? InventoryItem::query()->when(! $store, fn ($w) => $w->where('active', true))
                ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('name', 'like', "%{$q}%")->orWhere('code', 'like', "%{$q}%")))
                ->when($request->query('category'), fn ($w, $c) => $w->where('category', $c))
                ->when($request->boolean('low'), fn ($w) => $w->low())
                ->orderByDesc('active')->orderBy('category')->orderBy('name')->get() : collect(),
            'categories' => InventoryItem::whereNotNull('category')->distinct()->orderBy('category')->pluck('category'),
            'requests' => $tab === 'requests' ? (clone $asks)->with('item', 'user')->orderByRaw("case when status = 'waiting' then 0 else 1 end")->latest('id')->paginate(40)->withQueryString() : null,
            'rows' => $tab === 'out' ? $out : ($tab === 'mine' ? Inventory::out(Inventory::holder(auth()->user())) : collect()),
            'history' => $tab === 'history' ? InventoryMovement::with('item', 'slip', 'user')->latest('id')->paginate(60)->withQueryString() : null,
            'sum' => [
                'items' => InventoryItem::where('active', true)->count(), 'low' => InventoryItem::low()->count(),
                'waiting' => (clone $asks)->where('status', 'waiting')->count(), 'out' => $out->count(), 'late' => $out->where('late', true)->count(),
                'value' => $store ? InventoryItem::where('active', true)->sum(DB::raw('quantity * coalesce(unit_cost, 0)')) : 0,
            ],
        ]);
    }

    public function show(InventoryItem $item)
    {
        return view('admin.inventory-item', [
            'item' => $item, 'categories' => InventoryItem::whereNotNull('category')->distinct()->orderBy('category')->pluck('category'),
            'rows' => Inventory::out()->filter(fn ($r) => $r['item']->id === $item->id),
            'history' => $item->movements()->with('slip', 'user')->latest('id')->paginate(40),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->data($request);
        $opening = (float) ($request->validate(['quantity' => ['nullable', 'numeric', 'min:0', 'max:9999999']])['quantity'] ?? 0);
        $item = DB::transaction(function () use ($data, $opening) {
            $item = InventoryItem::create($data);
            if ($opening > 0) {
                Inventory::receive($item, $opening, 'Already in the store');
            }

            return $item;
        });

        return redirect()->route('admin.inventory')->with('status', "{$item->name} added.");
    }

    public function update(Request $request, InventoryItem $item)
    {
        $data = $this->data($request, $item) + ['active' => $request->boolean('active')];
        if ($item->returnable && ! $data['returnable'] && Inventory::out()->contains(fn ($r) => $r['item']->id === $item->id)) {
            throw ValidationException::withMessages(['returnable' => 'Some of these are still out with people. Take them back first.']);
        }
        $item->update($data);

        return back()->with('status', 'Saved.');
    }

    public function receive(Request $request, InventoryItem $item)
    {
        $d = $request->validate(['qty' => ['required', 'numeric', 'gt:0', 'max:9999999'], 'reference' => ['nullable', 'string', 'max:120']]);
        Inventory::receive($item, (float) $d['qty'], $d['reference'] ?? null);

        return back()->with('status', "{$item->name}: {$item->refresh()->amount()} in the store now.");
    }

    public function count(Request $request, InventoryItem $item)
    {
        $d = $request->validate(['counted' => ['required', 'numeric', 'min:0', 'max:9999999'], 'why' => ['required', 'string', 'max:300']], ['why.required' => 'Say why the count is different: damaged, lost, miscounted.']);
        Inventory::count($item, (float) $d['counted'], $d['why']);

        return back()->with('status', "{$item->name}: count corrected to {$item->refresh()->amount()}.");
    }

    /* Requests */

    public function ask(Request $request, InventoryItem $item)
    {
        abort_unless($item->active, 404);
        $d = $request->validate(['qty' => ['required', 'numeric', 'gt:0', 'max:99999'], 'reason' => ['nullable', 'string', 'max:300'], 'needed_by' => ['nullable', 'date', 'after_or_equal:today']]);
        InventoryRequest::create(['item_id' => $item->id, 'quantity' => $d['qty'], 'user_id' => auth()->id(), 'reason' => $d['reason'] ?? null, 'needed_by' => $d['needed_by'] ?? null]);

        return redirect()->route('admin.inventory', ['tab' => 'requests'])->with('status', "The store can see that you need {$item->amount((float) $d['qty'])} of {$item->name}.");
    }

    public function give(Request $request, InventoryRequest $ask)
    {
        $d = $request->validate(['due' => ['nullable', 'date', 'after_or_equal:today'], 'reply' => ['nullable', 'string', 'max:300']]);
        $slip = Inventory::give($ask, $d['due'] ?? null, $d['reply'] ?? null);

        return back()->with('status', "Given to {$slip->name}, slip {$slip->number}.");
    }

    public function decline(Request $request, InventoryRequest $ask)
    {
        Inventory::handle($ask, 'declined', $request->validate(['reply' => ['required', 'string', 'max:300']], ['reply.required' => 'Say why, so they know what to do next.'])['reply']);

        return back()->with('status', 'Declined. They can see your reason.');
    }

    public function cancel(InventoryRequest $ask)
    {
        abort_unless($ask->user_id === auth()->id(), 403);
        Inventory::handle($ask, 'cancelled');

        return back()->with('status', 'Request cancelled.');
    }

    /* The store desk */

    public function desk(Request $request)
    {
        return view('admin.desk', [
            'done' => $request->query('done') ? InventorySlip::with('movements.item')->where('number', $request->query('done'))->first() : null,
            'start' => (int) $request->query('item'),
            'data' => [
                'items' => InventoryItem::where('active', true)->orderBy('name')->get()->map(fn ($i) => ['id' => $i->id, 'name' => $i->name, 'code' => $i->code, 'unit' => $i->unit, 'qty' => $i->quantity, 'back' => $i->returnable, 'where' => $i->location]),
                'people' => User::where('active', true)->orderBy('name')->get(['id', 'name'])->map(fn ($u) => ['id' => $u->id, 'name' => $u->name]),
                'out' => Inventory::out()->map(fn ($r) => ['item' => $r['item']->id, 'name' => $r['item']->name, 'unit' => $r['item']->unit, 'who' => $r['name'], 'holder' => $r['holder'], 'person' => $r['person_id'], 'qty' => $r['qty'], 'since' => $r['since']->format('j M'), 'due' => $r['due']?->format('j M'), 'late' => $r['late']]),
            ],
        ]);
    }

    public function log(Request $request)
    {
        $d = $request->validate([
            'token' => ['nullable', 'regex:/^[a-f0-9]{40}$/'],
            'direction' => ['required', 'in:out,back'], 'person_id' => ['nullable', 'integer', 'exists:users,id'], 'name' => ['nullable', 'required_without:person_id', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'], 'note' => ['nullable', 'string', 'max:300'], 'signature' => ['nullable', 'string', 'max:300000'],
            'lines' => ['required', 'array', 'min:1', 'max:60'], 'lines.*.id' => ['required', 'integer', 'distinct'], 'lines.*.qty' => ['required', 'numeric', 'gt:0', 'max:99999'], 'lines.*.due' => ['nullable', 'date', 'after_or_equal:today'],
        ], ['name.required_without' => 'Say who it is.', 'lines.required' => 'Add at least one item.', 'lines.*.due.after_or_equal' => 'The due date has already passed.']);
        $slip = isset($d['token']) ? $this->once($d['token'], $d) : Inventory::desk($d['direction'], $d, $d['lines']);

        return $request->expectsJson()
            ? response()->json(['go' => route('admin.inventory.desk', ['done' => $slip->number])])
            : back()->with('status', "{$slip->number} saved.");
    }

    /** The same visit sent twice (double tap, lost answer) gives back the first slip instead of counting again */
    private function once(string $token, array $d): InventorySlip
    {
        $key = 'desk:' . auth()->id() . ':' . $token;

        return Cache::lock($key . ':lock', 30)->block(15, function () use ($key, $d) {
            if ($slip = InventorySlip::find(Cache::get($key))) {
                return $slip;
            }
            $slip = Inventory::desk($d['direction'], $d, $d['lines']);
            Cache::put($key, $slip->id, now()->addDay());

            return $slip;
        });
    }

    public function slip(InventorySlip $slip)
    {
        abort_unless(Inventory::runsStore() || $slip->person_id === auth()->id(), 403);

        return view('admin.slip', ['slip' => $slip->load('movements.item', 'user')]);
    }

    private function data(Request $request, ?InventoryItem $item = null): array
    {
        $d = $request->validate([
            'name' => ['required', 'string', 'max:160'], 'code' => ['nullable', 'string', 'max:60', Rule::unique('inventory_items')->ignore($item)], 'category' => ['nullable', 'string', 'max:60'],
            'unit' => ['required', 'string', 'max:20'], 'low_level' => ['nullable', 'numeric', 'min:0', 'max:9999999'], 'unit_cost' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'location' => ['nullable', 'string', 'max:120'], 'notes' => ['nullable', 'string', 'max:1000'],
        ], ['code.unique' => 'Another item already has that code.']);

        return ['low_level' => $d['low_level'] ?? 0, 'returnable' => $request->boolean('returnable')] + $d;
    }
}
