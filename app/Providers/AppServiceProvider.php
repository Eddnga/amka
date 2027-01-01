<?php

namespace App\Providers;

use App\Models\{Batch, Material, Order, Variant};
use App\Support\{Cart, Content};
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\{Model, Relations\Relation};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Mail, RateLimiter, URL, View};
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Some file managers drop empty folders when they extract a zip
        foreach (['app', 'framework/cache/data', 'framework/sessions', 'framework/views', 'logs'] as $dir) {
            is_dir($path = storage_path($dir)) || @mkdir($path, 0775, true);
        }
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }
        Model::preventLazyLoading($this->app->runningUnitTests());
        Relation::enforceMorphMap(['material' => Material::class, 'variant' => Variant::class, 'batch' => Batch::class, 'order' => Order::class, 'hub_charge' => \App\Models\HubCharge::class]);

        Mail::extend('bridge', fn (array $c) => new \App\Mail\Transport\BridgeTransport((string) ($c['url'] ?? ''), (string) ($c['key'] ?? ''), (int) ($c['timeout'] ?? 15)));

        RateLimiter::for('orders', fn (Request $r) => [Limit::perMinute(5)->by('m'.$r->ip()), Limit::perDay(40)->by('d'.$r->ip())]);
        RateLimiter::for('newsletter', fn (Request $r) => [Limit::perMinute(5)->by('n'.$r->ip()), Limit::perDay(30)->by('nd'.$r->ip())]);
        RateLimiter::for('admin-login', fn (Request $r) => Limit::perMinute(6)->by($r->ip().'|'.strtolower((string) $r->input('email'))));

        View::share('c', new class {
            public function __call($name, $args) { return Content::$name(...$args); }
            public function __get($key) { return Content::get($key); }
        });
        View::composer('site.*', fn ($v) => $v->with([
            'hasBlog' => once(fn () => \App\Models\Post::live()->exists()),
            'cartCount' => Cart::count(),
            'navCategories' => once(fn () => \App\Models\Category::whereHas('products', fn ($q) => $q->where('published', true))->orderBy('sort')->orderBy('name')->get()),
        ]));
    }
}
