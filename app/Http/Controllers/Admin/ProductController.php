<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Batch, Category, Material, Product, Variant};
use App\Support\{Media, Once, Pop, Stock};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    public function index()
    {
        return view('admin.products', [
            'products' => Product::with('variants', 'category')->withCount('recipe')->orderBy('sort')->orderBy('name')->get(),
            'categories' => Category::withCount('products')->orderBy('sort')->orderBy('name')->get(),
        ]);
    }

    public function create() { return Pop::show('admin.product-new', $this->formData(new Product(['low_stock' => 3, 'published' => true])), 'admin.products.index'); }

    public function edit(Product $product) { return view('admin.product', $this->formData($product->load('variants', 'recipe.material'))); }

    public function store(Request $request)
    {
        $request->validate(['token' => ['nullable', 'regex:/^[a-f0-9]{40}$/']]);
        $slug = Once::run($request->input('token'), fn () => $this->save($request, new Product)->slug);

        return Pop::saved(route('admin.products.edit', $slug), 'Product added.');
    }

    public function update(Request $request, Product $product)
    {
        $this->save($request, $product);

        return Pop::saved(route('admin.products.edit', $product), 'Saved.');
    }

    public function destroy(Product $product)
    {
        $ids = $product->variants()->pluck('id');
        if (Batch::whereIn('variant_id', $ids)->whereIn('status', ['planned', 'active'])->exists()) {
            throw ValidationException::withMessages(['product' => 'This product is still in production. Finish or cancel its batches first, or just hide it from the shop.']);
        }
        // Kept in the background so old orders and reports stay right
        $product->update(['published' => false, 'slug' => $product->slug . '-' . $product->id . '-removed']);
        $product->delete();

        return redirect()->route('admin.products.index')->with('status', "{$product->name} was removed.");
    }

    /** Count correction, opening stock, damage or gifts. Normal stock comes from finished batches. */
    public function stock(Request $request, Variant $variant)
    {
        $data = $request->validate(['change' => ['required', 'integer', 'not_in:0', 'between:-100000,100000'], 'reason' => ['required', 'in:opening,count,damaged,gift'], 'unit_cost' => ['nullable', 'numeric', 'min:0'], 'note' => ['nullable', 'string', 'max:300']]);
        if ($data['change'] > 0) {
            if (in_array($data['reason'], ['damaged', 'gift'], true)) {
                throw ValidationException::withMessages(['change' => 'For damaged pieces or gifts, enter a minus number, e.g. -2.']);
            }
            Stock::add($variant, $data['change'], (float) ($data['unit_cost'] ?? 0), $data['reason'], null, ['reference' => 'Counted in'], $data['note'] ?? null);
        } else {
            Stock::take($variant, -$data['change'], $data['reason'], null, $data['note'] ?? null);
        }

        return back()->with('status', $variant->label() . ' now has ' . qty($variant->stock) . ' in stock.');
    }

    /** An editor's save: only what customers read and see */
    public function words(Request $request, Product $product)
    {
        $data = $request->validate(self::wordRules(), [], ['photos.*' => 'photo']);
        [$photos, $gone] = $this->photos($request, $product);
        $product->update(collect($data)->only('name', 'category_id', 'summary', 'description', 'materials_care')->all() + ['photos' => $photos, 'featured' => $request->boolean('featured')]);
        array_map(Media::delete(...), $gone);

        return Pop::saved(route('admin.products.edit', $product), 'Saved. The shop shows it now.');
    }

    private static function wordRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:160'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'summary' => ['nullable', 'string', 'max:300'],
            'description' => ['nullable', 'string', 'max:10000'],
            'materials_care' => ['nullable', 'string', 'max:500'],
            'photos' => ['nullable', 'array', 'max:8'],
            'photos.*' => array_slice(Media::RULE, 1),
            'keep' => ['nullable', 'array'], 'keep.*' => ['string'],
        ];
    }

    /** Photos: the ones kept, in their order, then the new ones. Returns [photos, removed] */
    private function photos(Request $request, Product $product): array
    {
        $old = $product->photos ?? [];
        $keep = array_values(array_intersect($request->input('keep', []), $old));
        $new = array_map(fn ($f) => Media::store($f, 'products'), $request->file('photos', []));

        return [array_merge($keep, $new), array_diff($old, $keep)];
    }

    private function formData(Product $product): array
    {
        return ['product' => $product, 'categories' => Category::orderBy('sort')->orderBy('name')->get(), 'materials' => Material::orderBy('name')->get()];
    }

    private function save(Request $request, Product $product): Product
    {
        $data = $request->validate([
            ...self::wordRules(),
            'price' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'old_price' => ['nullable', 'numeric', 'gt:price', 'max:99999999'],
            'low_stock' => ['required', 'integer', 'min:0', 'max:100000'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'variants' => ['required', 'array', 'min:1', 'max:40'],
            'variants.*.id' => ['nullable', 'integer'],
            'variants.*.name' => ['nullable', 'string', 'max:80'],
            'variants.*.sku' => ['nullable', 'string', 'max:40', 'distinct'],
            'variants.*.price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'recipe' => ['nullable', 'array', 'max:60'],
            'recipe.*.material_id' => ['nullable', 'exists:materials,id'],
            'recipe.*.qty' => ['nullable', 'required_with:recipe.*.material_id', 'numeric', 'gt:0', 'max:999999'],
        ], ['old_price.gt' => 'The old price must be higher than the price now.', 'recipe.*.qty.required_with' => 'Say how much of each material one piece needs.'], ['photos.*' => 'photo', 'variants.*.sku' => 'code']);

        DB::transaction(function () use ($request, $product, $data) {
            [$photos, $gone] = $this->photos($request, $product);
            $product->fill(collect($data)->only('name', 'category_id', 'summary', 'description', 'materials_care', 'price', 'old_price', 'low_stock')->all() + ['sort' => $data['sort'] ?? 0]);
            $product->fill(['photos' => $photos, 'published' => $request->boolean('published'), 'featured' => $request->boolean('featured'), 'made_to_order' => $request->boolean('made_to_order')]);
            $product->slug ??= Product::uniqueSlug($data['name']);
            $product->save();
            array_map(Media::delete(...), $gone);

            $seen = [];
            foreach (array_values($data['variants']) as $i => $row) {
                $v = isset($row['id']) ? $product->variants()->findOrFail($row['id']) : new Variant(['product_id' => $product->id]);
                $name = trim($row['name'] ?? '') ?: 'Standard';
                $sku = strtoupper(trim($row['sku'] ?? '')) ?: ($v->sku ?: $this->sku($product, $name));
                if (Variant::withTrashed()->where('sku', $sku)->when($v->id, fn ($q) => $q->whereKeyNot($v->id))->exists()) {
                    throw ValidationException::withMessages(['variants' => "The code {$sku} is already used by another product."]);
                }
                $v->fill(['name' => $name, 'sku' => $sku, 'price' => $row['price'] ?? null, 'sort' => $i])->save();
                $seen[] = $v->id;
            }
            foreach ($product->variants()->whereNotIn('id', $seen)->get() as $gone) {
                if ($gone->stock > 0 || Batch::where('variant_id', $gone->id)->whereIn('status', ['planned', 'active'])->exists()) {
                    throw ValidationException::withMessages(['variants' => "{$gone->name} still has stock or is in production, so it can't be removed."]);
                }
                $gone->delete();
            }

            $product->recipe()->delete();
            foreach (collect($data['recipe'] ?? [])->filter(fn ($r) => ! empty($r['material_id']))->groupBy('material_id') as $id => $rows) {
                $product->recipe()->create(['material_id' => $id, 'qty' => $rows->sum('qty')]);
            }
        });

        return $product;
    }

    private function sku(Product $product, string $variant): string
    {
        $base = strtoupper(Str::limit(Str::slug($product->name, ''), 4, '')) . '-' . $product->id . ($variant === 'Standard' ? '' : '-' . strtoupper(Str::limit(Str::slug($variant, ''), 4, '')));
        for ($sku = $base, $n = 2; Variant::withTrashed()->where('sku', $sku)->exists(); $n++) {
            $sku = $base . $n;
        }

        return $sku;
    }
}
