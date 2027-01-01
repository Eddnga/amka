<?php

namespace App\Http\Controllers;

use App\Models\{Category, HubPlan, Post, Product};
use App\Support\Content;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    public function home()
    {
        $live = Product::live()->with('variants');
        $newest = (clone $live)->latest('id')->take(8)->get();
        $featured = (clone $live)->where('featured', true)->orderBy('sort')->latest('id')->take(8)->get();

        return view('site.home', [
            'featured' => $featured->isNotEmpty() ? $featured : $live->orderBy('sort')->latest('id')->take(8)->get(),
            'offers' => (clone $live)->whereColumn('old_price', '>', 'price')->latest('id')->take(4)->get(),
            'newest' => Product::live()->count() > 8 ? $newest : collect(),
            'heroes' => (clone $live)->orderByDesc('featured')->orderBy('sort')->get()->filter(fn ($p) => $p->photo())->take(3)->values(),
            'categories' => $this->categories(),
            'plans' => $this->plans(),
            'stories' => Post::live()->latest('goes_live_at')->take(3)->get(),
        ]);
    }

    /** The page that invites young designers to work at the hub */
    public function hub()
    {
        abort_if(Content::get('hubpage_title') === '', 404);

        return view('site.hub', ['plans' => $this->plans()]);
    }

    /** Hearts are kept on the visitor's own phone; this page just shows the ones it asks for */
    public function saved(Request $request)
    {
        $ids = collect(explode(',', (string) $request->query('ids')))->filter(fn ($i) => ctype_digit($i))->unique()->take(60);

        return view('site.saved', ['products' => Product::live()->with('variants')->findMany($ids), 'asked' => $request->has('ids')]);
    }

    public function index(Request $request)
    {
        $request->validate(['q' => ['nullable', 'string', 'max:80'], 'category' => ['nullable', 'string', 'max:120'], 'sort' => ['nullable', 'in:new,low,high']]);
        $category = $request->filled('category') ? Category::where('slug', $request->category)->firstOrFail() : null;
        $q = trim((string) $request->q);
        $products = Product::live()->with('variants')
            ->when($category, fn ($w) => $w->where('category_id', $category->id))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('name', 'like', "%{$q}%")->orWhere('summary', 'like', "%{$q}%")));
        match ($request->sort) {
            'low' => $products->orderBy('price'),
            'high' => $products->orderByDesc('price'),
            'new' => $products->latest('id'),
            default => $products->orderBy('sort')->latest('id'),
        };

        return view('site.shop', ['products' => $products->paginate(24)->withQueryString(), 'categories' => $this->categories(), 'category' => $category, 'q' => $q]);
    }

    public function show(Product $product)
    {
        abort_unless($product->published || auth()->check(), 404);
        $product->load('variants', 'category');

        return view('site.product', [
            'product' => $product,
            'more' => Product::live()->with('variants')->whereKeyNot($product->id)
                ->orderByRaw('case when category_id = ? then 0 else 1 end', [$product->category_id ?? 0])->latest('id')->take(4)->get(),
        ]);
    }

    public function sitemap()
    {
        return response()->view('site.sitemap', ['products' => Product::live()->get(), 'posts' => Post::live()->latest('goes_live_at')->get(), 'categories' => $this->categories()])->header('Content-Type', 'application/xml');
    }

    public function robots()
    {
        return response("User-agent: *\nDisallow: /admin\nDisallow: /basket\nDisallow: /order\n\nSitemap: " . route('sitemap') . "\n")->header('Content-Type', 'text/plain');
    }

    /** Hub prices, always the ones set in the dashboard: days first, then months, then years */
    private function plans()
    {
        return HubPlan::where('active', true)->orderBy('price')->get()->sortBy(fn ($p) => array_search($p->period, array_keys(HubPlan::PERIODS)))->values();
    }

    private function categories()
    {
        return Category::whereHas('products', fn ($q) => $q->where('published', true))
            ->withCount(['products' => fn ($q) => $q->where('published', true)])
            ->with(['products' => fn ($q) => $q->where('published', true)->orderByDesc('featured')->orderBy('sort')])->orderBy('sort')->orderBy('name')->get();
    }
}
