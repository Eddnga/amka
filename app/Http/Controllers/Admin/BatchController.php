<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Batch, Material, Movement, Product};
use App\Support\Production;
use Illuminate\Http\Request;

class BatchController extends Controller
{
    public function index(Request $request)
    {
        $open = Batch::with('variant.product')->whereIn('status', ['planned', 'active'])->orderByRaw('due_on is null')->orderBy('due_on')->get();
        // Columns: planned, then each stage. A stage that was renamed in settings still shows while it holds batches.
        $stages = collect(Production::stages())->merge($open->where('status', 'active')->pluck('stage'))->filter()->unique()->values();

        return view('admin.batches', [
            'open' => $open, 'stages' => $stages,
            'done' => Batch::with('variant.product')->whereIn('status', ['done', 'cancelled'])->latest('updated_at')->paginate(20),
            'products' => Product::with('variants')->orderBy('name')->get(),
            'prefill' => $request->only('variant', 'qty', 'order'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'variant_id' => ['required', 'exists:variants,id'], 'planned' => ['required', 'integer', 'min:1', 'max:100000'],
            'order_id' => ['nullable', 'exists:orders,id'], 'team' => ['nullable', 'string', 'max:120'], 'due_on' => ['nullable', 'date'], 'note' => ['nullable', 'string', 'max:1000'],
        ], [], ['variant_id' => 'product', 'planned' => 'quantity']);

        return redirect()->route('admin.batches.show', Production::plan($data))->with('status', 'Batch planned. Start it when the materials are ready.');
    }

    public function show(Batch $batch)
    {
        $batch->load('variant.product', 'events.user', 'order', 'lot');
        $moves = $batch->movements()->where('item_type', 'material')->with('item', 'lot.supplier')->get();

        return view('admin.batch', [
            'batch' => $batch, 'stages' => Production::stages(), 'needs' => $batch->status === 'planned' ? Production::needs($batch) : [],
            'used' => $moves->groupBy(fn ($m) => $m->item_id)->map(fn ($r) => ['material' => $r->first()->item, 'qty' => -$r->sum('qty'), 'cost' => -$r->sum(fn ($m) => $m->qty * $m->unit_cost),
                'from' => $r->pluck('lot')->unique('id')->map(fn ($l) => trim(($l->supplier?->name ?? 'No supplier') . ' ' . $l->received_on->format('j M')))->unique()->implode(', ')])->filter(fn ($u) => abs($u['qty']) > 0.0001),
            'sales' => $batch->lot ? Movement::where('lot_id', $batch->lot->id)->where('ref_type', 'order')->with('ref')->get()->groupBy('ref_id')->map(fn ($r) => ['order' => $r->first()->ref, 'qty' => -$r->sum('qty')])->filter(fn ($s) => $s['qty'] > 0) : collect(),
            'materials' => Material::orderBy('name')->get(),
        ]);
    }

    public function start(Batch $batch)
    {
        Production::start($batch);

        return back()->with('status', 'Started. The materials have left the store.');
    }

    public function stage(Request $request, Batch $batch)
    {
        $data = $request->validate(['stage' => ['required', \Illuminate\Validation\Rule::in(Production::stages())], 'note' => ['nullable', 'string', 'max:1000']]);
        Production::moveTo($batch, $data['stage'], $data['note'] ?? null);

        return back()->with('status', 'Moved to ' . $data['stage'] . '.');
    }

    public function material(Request $request, Batch $batch)
    {
        $data = $request->validate(['material_id' => ['required', 'exists:materials,id'], 'direction' => ['required', 'in:more,less'], 'qty' => ['required', 'numeric', 'gt:0', 'max:9999999'], 'note' => ['nullable', 'string', 'max:300']]);
        Production::adjust($batch, Material::findOrFail($data['material_id']), $data['direction'] === 'more' ? (float) $data['qty'] : -(float) $data['qty'], $data['note'] ?? null);

        return back()->with('status', 'Materials updated.');
    }

    public function finish(Request $request, Batch $batch)
    {
        $data = $request->validate(['good' => ['required', 'integer', 'min:0', 'max:100000'], 'rejected' => ['required', 'integer', 'min:0', 'max:100000'], 'labour_cost' => ['nullable', 'numeric', 'min:0'], 'other_cost' => ['nullable', 'numeric', 'min:0'], 'note' => ['nullable', 'string', 'max:1000']]);
        Production::finish($batch, $data['good'], $data['rejected'], (float) ($data['labour_cost'] ?? 0), (float) ($data['other_cost'] ?? 0), $data['note'] ?? null);

        return back()->with('status', "Finished. {$data['good']} pieces are now in stock, ready to sell.");
    }

    public function cancel(Request $request, Batch $batch)
    {
        Production::cancel($batch, $request->validate(['note' => ['nullable', 'string', 'max:300']])['note'] ?? null);

        return back()->with('status', 'Batch cancelled. Its materials are back in the store.');
    }
}
