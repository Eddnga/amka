<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Delivery, InventoryItem, Material, Paper, Supplier};
use App\Support\{Deliveries, Once};
use Illuminate\Http\{Request, UploadedFile};
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\{Rule, ValidationException};

class DeliveryController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));

        return view('admin.deliveries', [
            'q' => $q, 'missing' => Delivery::doesntHave('papers')->count(),
            'deliveries' => Delivery::with('supplier', 'papers', 'lots.item', 'received.item')
                ->when($request->boolean('missing'), fn ($w) => $w->doesntHave('papers'))
                ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('number', 'like', "%{$q}%")
                    ->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', "%{$q}%"))->orWhereHas('papers', fn ($s) => $s->where('number', 'like', "%{$q}%"))))
                ->latest('received_on')->latest('id')->paginate(30)->withQueryString(),
        ]);
    }

    public function create(Request $request)
    {
        return view('admin.deliver', [
            'suppliers' => Supplier::orderBy('name')->pluck('name'), 'limits' => $this->limits(),
            'start' => $request->query('item') ? 'item-' . (int) $request->query('item') : ($request->query('material') ? 'material-' . (int) $request->query('material') : ''),
            'things' => InventoryItem::where('active', true)->orderBy('name')->get()->map(fn ($i) => ['key' => "item-{$i->id}", 'name' => $i->name, 'code' => $i->code, 'unit' => $i->unit, 'qty' => $i->quantity, 'what' => 'Store item'])
                ->concat(Material::orderBy('name')->get()->map(fn ($m) => ['key' => "material-{$m->id}", 'name' => $m->name, 'code' => null, 'unit' => $m->unit, 'qty' => $m->stock, 'what' => 'Material'])),
        ]);
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'token' => ['nullable', 'regex:/^[a-f0-9]{40}$/'],
            'supplier' => ['nullable', 'string', 'max:160'], 'received_on' => ['required', 'date', 'before_or_equal:tomorrow'], 'note' => ['nullable', 'string', 'max:300'],
            'lines' => ['required', 'array', 'min:1', 'max:60'], 'lines.*.key' => ['required', 'distinct', 'regex:/^(item|material)-\d+$/'],
            'lines.*.qty' => ['required', 'numeric', 'gt:0', 'max:9999999'], 'lines.*.cost' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'papers' => ['nullable', 'array', 'max:10'],
        ] + $this->paperRules('papers.*.'), $this->messages() + ['lines.required' => 'Add what came in.', 'lines.*.qty.gt' => 'Say how many came in.']);

        $lines = collect($d['lines'])->map(function ($l) {
            [$type, $id] = explode('-', $l['key']);
            $thing = $type === 'item' ? InventoryItem::where('active', true)->find($id) : Material::find($id);
            if (! $thing) {
                throw ValidationException::withMessages(['lines' => 'One of the things is no longer in the list. Refresh the page.']);
            }
            // Material costs go into the cost of every product made from them
            if ($type === 'material' && ! isset($l['cost'])) {
                throw ValidationException::withMessages(['lines' => "Enter the total paid for {$thing->name}. Put 0 if it was free."]);
            }

            return ['type' => $type, 'id' => (int) $id, 'qty' => (float) $l['qty'], 'cost' => isset($l['cost']) ? (float) $l['cost'] : null];
        })->all();
        $number = Once::run($d['token'] ?? null, fn () => Deliveries::receive($lines, $d['received_on'], $d['supplier'] ?? null, $d['note'] ?? null, $d['papers'] ?? [])->number);
        $request->session()->flash('status', "{$number} saved. Everything is now in the store.");

        return $this->go($request, $number);
    }

    public function show(Delivery $delivery)
    {
        return view('admin.delivery', ['d' => $delivery->load('supplier', 'user', 'papers.user', 'lots.item', 'received.item'), 'limits' => $this->limits()]);
    }

    public function addPaper(Request $request, Delivery $delivery)
    {
        $d = $request->validate(['token' => ['nullable', 'regex:/^[a-f0-9]{40}$/']] + $this->paperRules(''), $this->messages());
        Once::run($d['token'] ?? null, fn () => Deliveries::paper($delivery, $d['kind'], $d['number'] ?? null, $d['file'])->id);
        $request->session()->flash('status', 'Paper added.');

        return $this->go($request, $delivery->number);
    }

    public function paper(Paper $paper)
    {
        abort_unless(Storage::disk('local')->exists($paper->file), 404, 'This file is missing from the server.');

        return Storage::disk('local')->response($paper->file, str_replace(['/', '\\', '%'], '-', $paper->delivery->number . ' ' . $paper->label()) . '.' . pathinfo($paper->file, PATHINFO_EXTENSION), ['Content-Type' => $paper->mime]);
    }

    /** Papers are proof, so only an admin can take one away */
    public function removePaper(Paper $paper)
    {
        $paper->delete();
        Storage::disk('local')->delete($paper->file);

        return back()->with('status', 'Paper removed.');
    }

    private function go(Request $request, string $number)
    {
        $url = route('admin.deliveries.show', $number);

        return $request->expectsJson() ? response()->json(['go' => $url]) : redirect($url);
    }

    private function paperRules(string $p): array
    {
        return [$p . 'kind' => ['required', Rule::in(array_keys(Paper::KINDS))], $p . 'number' => ['nullable', 'string', 'max:80'],
            $p . 'file' => ['required', 'file', 'mimetypes:' . implode(',', Paper::TYPES), 'max:10240']];
    }

    private function messages(): array
    {
        $big = 'That file is too big for this server. Use a file under ' . round($this->limits()['file'] / 1048576, 1) . ' MB.';
        $m = [];
        foreach (['', 'papers.*.'] as $p) {
            $m += [$p . 'file.required' => 'Choose the photo or PDF.', $p . 'file.mimetypes' => 'Papers must be photos (JPG, PNG) or PDF files.', $p . 'file.uploaded' => $big, $p . 'file.max' => $big];
        }

        return $m;
    }

    /** What this server accepts, so the page can say so before sending */
    private function limits(): array
    {
        return ['file' => (int) min(UploadedFile::getMaxFilesize(), 10 * 1048576), 'all' => ini_parse_quantity((string) ini_get('post_max_size')) ?: 1073741824];
    }
}
