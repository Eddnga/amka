<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Lot, Material, Movement, RecipeLine, Supplier};
use App\Support\Stock;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class MaterialController extends Controller
{
    public function index()
    {
        return view('admin.materials', [
            'materials' => Material::orderBy('name')->get(),
            'values' => Lot::where('item_type', 'material')->where('remaining', '>', 0)->selectRaw('item_id, sum(remaining * unit_cost) as value')->groupBy('item_id')->pluck('value', 'item_id'),
            'suppliers' => Supplier::withCount('lots')->orderBy('name')->get(),
        ]);
    }

    public function show(Material $material)
    {
        return view('admin.material', [
            'material' => $material,
            'lots' => $material->lots()->with('supplier')->latest('received_on')->latest('id')->take(50)->get(),
            'moves' => Movement::whereMorphedTo('item', $material)->with('ref', 'user', 'lot')->latest('id')->take(100)->get(),
            'suppliers' => Supplier::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $m = Material::create($this->data($request));

        return redirect()->route('admin.materials.show', $m)->with('status', "{$m->name} added. Now record the first delivery.");
    }

    public function update(Request $request, Material $material)
    {
        $material->update($this->data($request));

        return back()->with('status', 'Saved.');
    }

    public function destroy(Material $material)
    {
        if ($material->stock > 0 || RecipeLine::where('material_id', $material->id)->whereHas('material')->exists()) {
            throw ValidationException::withMessages(['material' => 'This material still has stock or is in a product recipe, so it can\'t be removed.']);
        }
        $material->delete();

        return redirect()->route('admin.materials')->with('status', "{$material->name} was removed.");
    }

    /** A delivery from a supplier */
    public function receive(Request $request)
    {
        $data = $request->validate([
            'material_id' => ['required', 'exists:materials,id'], 'qty' => ['required', 'numeric', 'gt:0', 'max:9999999'],
            'total_cost' => ['required', 'numeric', 'min:0', 'max:999999999'], 'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'reference' => ['nullable', 'string', 'max:120'], 'received_on' => ['required', 'date', 'before_or_equal:tomorrow'],
        ]);
        $m = Material::findOrFail($data['material_id']);
        Stock::add($m, (float) $data['qty'], round($data['total_cost'] / $data['qty'], 4), 'received', null,
            ['supplier_id' => $data['supplier_id'] ?? null, 'reference' => $data['reference'] ?? null, 'received_on' => $data['received_on']]);

        return back()->with('status', qty($data['qty']) . " {$m->unit} of {$m->name} received. In the store now: " . qty($m->stock) . '.');
    }

    public function stock(Request $request, Material $material)
    {
        $data = $request->validate(['change' => ['required', 'numeric', 'not_in:0', 'between:-9999999,9999999'], 'reason' => ['required', 'in:count,damaged'], 'note' => ['nullable', 'string', 'max:300']]);
        if ($data['change'] > 0) {
            if ($data['reason'] === 'damaged') {
                throw ValidationException::withMessages(['change' => 'For damaged or lost material, enter a minus number, e.g. -2.']);
            }
            Stock::add($material, (float) $data['change'], (float) ($material->lots()->latest('id')->value('unit_cost') ?? 0), 'count', null, ['reference' => 'Count correction'], $data['note'] ?? null);
        } else {
            Stock::take($material, -$data['change'], $data['reason'], null, $data['note'] ?? null);
        }

        return back()->with('status', "{$material->name} now: " . qty($material->stock) . " {$material->unit}.");
    }

    private function data(Request $request): array
    {
        return $request->validate(['name' => ['required', 'string', 'max:160'], 'unit' => ['required', 'string', 'max:20'], 'low_stock' => ['required', 'numeric', 'min:0', 'max:9999999']]);
    }
}
