<?php

use App\Http\Controllers\{BlogController as SiteBlogController, CheckoutController, NewsletterController as SiteNewsletterController, ShopController};
use App\Http\Controllers\Admin\{AuthController, BatchController, BlogController, CategoryController, ContentController, DashboardController, DeliveryController, HubController, InsightController, InventoryController, MaterialController, NewsletterController, OrderController, PosController, ProductController, ReportController, SettingsController, SupplierController, TraceController, UserController};
use Illuminate\Support\Facades\Route;

/* The shop */
Route::get('/', [ShopController::class, 'home'])->name('home');
Route::get('shop', [ShopController::class, 'index'])->name('shop');
Route::get('saved', [ShopController::class, 'saved'])->name('saved');
Route::get('product/{product}', [ShopController::class, 'show'])->name('product');
Route::get('designers', [ShopController::class, 'hub'])->name('hub');
Route::get('blog', [SiteBlogController::class, 'index'])->name('blog');
Route::get('blog/{post:slug}', [SiteBlogController::class, 'show'])->name('blog.post');
Route::get('sitemap.xml', [ShopController::class, 'sitemap'])->name('sitemap');
Route::get('robots.txt', [ShopController::class, 'robots']);

Route::get('basket', [CheckoutController::class, 'basket'])->name('basket');
Route::post('basket', [CheckoutController::class, 'add'])->name('basket.add');
Route::post('basket/update', [CheckoutController::class, 'update'])->name('basket.update');
Route::post('order', [CheckoutController::class, 'place'])->middleware('throttle:orders')->name('order.place');
Route::get('order/{order:token}', [CheckoutController::class, 'thanks'])->name('order.thanks');

Route::post('subscribe', [SiteNewsletterController::class, 'join'])->middleware('throttle:newsletter')->name('subscribe');
Route::get('newsletter/{subscriber:token}', [SiteNewsletterController::class, 'leave'])->name('newsletter.leave');
Route::post('newsletter/{subscriber:token}', [SiteNewsletterController::class, 'left']);

/* The dashboard */
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [AuthController::class, 'show'])->name('login');
        Route::post('login', [AuthController::class, 'login'])->middleware('throttle:admin-login');
    });
    Route::post('logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

    Route::middleware(['auth', 'role'])->group(function () {
        Route::get('/', DashboardController::class)->name('home');
        Route::post('password', [UserController::class, 'password'])->name('password');

        // The store: everyone can look, ask and see what they hold; the store team runs it
        Route::controller(InventoryController::class)->prefix('inventory')->name('inventory')->group(function () {
            Route::get('/', 'index');
            Route::post('items/{item}/ask', 'ask')->name('.ask');
            Route::post('requests/{ask}/cancel', 'cancel')->name('.cancel');
            Route::get('slips/{slip:number}', 'slip')->name('.slip');
            Route::middleware('role:store,production')->group(function () {
                Route::get('desk', 'desk')->name('.desk');
                Route::post('desk', 'log')->name('.log');
                Route::post('items', 'store')->name('.store');
                Route::get('items/{item}', 'show')->name('.item');
                Route::put('items/{item}', 'update')->name('.update');
                Route::post('items/{item}/count', 'count')->name('.count');
                Route::post('requests/{ask}/give', 'give')->name('.give');
                Route::post('requests/{ask}/decline', 'decline')->name('.decline');
            });
        });

        Route::middleware('role:cashier')->group(function () {
            Route::get('pos', [PosController::class, 'index'])->name('pos');
            Route::post('pos', [PosController::class, 'sell'])->name('pos.sell');
            Route::get('orders', [OrderController::class, 'index'])->name('orders');
            Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
            Route::get('orders/{order}/receipt', [OrderController::class, 'receipt'])->name('orders.receipt');
            Route::post('orders/{order}/status', [OrderController::class, 'status'])->name('orders.status');
            Route::post('orders/{order}/details', [OrderController::class, 'details'])->name('orders.details');
            Route::post('orders/{order}/pay', [OrderController::class, 'pay'])->name('orders.pay');
        });

        // Words and pictures: editors can do these, but not prices, stock or recipes
        Route::middleware('role:editor')->group(function () {
            Route::get('content', [ContentController::class, 'edit'])->name('content');
            Route::post('content', [ContentController::class, 'update'])->name('content.update');
            Route::controller(BlogController::class)->prefix('blog')->name('blog')->group(function () {
                Route::get('/', 'index');
                Route::get('new', 'create')->name('.create');
                Route::post('/', 'store')->name('.store');
                Route::post('photo', 'photo')->name('.photo');
                Route::get('{post:id}/edit', 'edit')->name('.edit');
                Route::put('{post:id}', 'update')->name('.update');
                Route::delete('{post:id}', 'destroy')->name('.destroy');
            });
            Route::controller(NewsletterController::class)->prefix('newsletters')->name('newsletters')->group(function () {
                Route::get('/', 'index');
                Route::get('new', 'create')->name('.create');
                Route::post('/', 'store')->name('.store');
                Route::get('{letter}', 'show')->name('.show')->whereNumber('letter');
                Route::get('{letter}/edit', 'edit')->name('.edit');
                Route::put('{letter}', 'update')->name('.update');
                Route::delete('{letter}', 'destroy')->name('.destroy');
                Route::post('{letter}/test', 'test')->name('.test')->middleware('throttle:10,1');
                Route::middleware('role:admin')->group(function () {
                    Route::post('{letter}/start', 'start')->name('.start');
                    Route::post('{letter}/next', 'next')->name('.next');
                });
            });
            Route::put('products/{product}/words', [ProductController::class, 'words'])->name('products.words');
        });
        Route::middleware('role:editor,production')->group(function () {
            Route::get('products', [ProductController::class, 'index'])->name('products.index');
            Route::get('products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
            Route::post('categories', [CategoryController::class, 'store'])->name('categories.store');
            Route::put('categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        });

        // The designer hub. Money is for cashiers, prices and cancelling for admins.
        Route::controller(HubController::class)->prefix('hub')->name('hub')->middleware('role:cashier,production,store')->group(function () {
            Route::get('/', 'index');
            Route::post('/', 'store')->name('.store');
            Route::get('{designer}', 'show')->name('.designer')->whereNumber('designer');
            Route::put('{designer}', 'update')->name('.update')->whereNumber('designer');
            Route::get('{designer}/statement', 'statement')->name('.statement');
            Route::post('{designer}/in', 'checkIn')->name('.in');
            Route::post('visits/{visit}/out', 'checkOut')->name('.out');
            Route::post('{designer}/give', 'give')->name('.give');
            Route::post('charges/{charge}/back', 'back')->name('.back');
            Route::post('{designer}/bring', 'bring')->name('.bring');
            Route::post('goods/{good}', 'good')->name('.good');
            Route::middleware('role:cashier')->group(function () {
                Route::post('{designer}/book', 'book')->name('.book');
                Route::post('{designer}/pay', 'pay')->name('.pay');
                Route::post('{designer}/charge', 'charge')->name('.charge');
            });
            Route::middleware('role:admin')->group(function () {
                Route::post('plans/save/{plan?}', 'savePlan')->name('.plan');
                Route::post('charges/{charge}/cancel', 'cancelCharge')->name('.uncharge');
                Route::post('payments/{payment}/cancel', 'cancelPayment')->name('.unpay');
            });
        });

        Route::middleware('role:production,store')->group(function () {
            Route::get('materials', [MaterialController::class, 'index'])->name('materials');
            Route::post('materials', [MaterialController::class, 'store'])->name('materials.store');
            Route::get('materials/{material}', [MaterialController::class, 'show'])->name('materials.show');
            Route::put('materials/{material}', [MaterialController::class, 'update'])->name('materials.update');
            Route::delete('materials/{material}', [MaterialController::class, 'destroy'])->name('materials.destroy');
            Route::post('materials/{material}/stock', [MaterialController::class, 'stock'])->name('materials.stock');
            Route::controller(DeliveryController::class)->prefix('deliveries')->name('deliveries')->group(function () {
                Route::get('/', 'index');
                Route::get('new', 'create')->name('.create');
                Route::post('/', 'store')->name('.store');
                Route::get('papers/{paper}', 'paper')->name('.paper');
                Route::delete('papers/{paper}', 'removePaper')->name('.unpaper')->middleware('role:admin');
                Route::get('{delivery:number}', 'show')->name('.show');
                Route::post('{delivery:number}/papers', 'addPaper')->name('.addpaper');
            });
            Route::post('suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
            Route::put('suppliers/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
        });

        Route::middleware('role:production')->group(function () {
            Route::resource('products', ProductController::class)->except('show', 'index', 'edit');
            Route::post('variants/{variant}/stock', [ProductController::class, 'stock'])->name('variants.stock');
            Route::delete('categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

            Route::get('production', [BatchController::class, 'index'])->name('batches');
            Route::post('production', [BatchController::class, 'store'])->name('batches.store');
            Route::get('production/{batch}', [BatchController::class, 'show'])->name('batches.show');
            Route::post('production/{batch}/start', [BatchController::class, 'start'])->name('batches.start');
            Route::post('production/{batch}/stage', [BatchController::class, 'stage'])->name('batches.stage');
            Route::post('production/{batch}/material', [BatchController::class, 'material'])->name('batches.material');
            Route::post('production/{batch}/finish', [BatchController::class, 'finish'])->name('batches.finish');
            Route::post('production/{batch}/cancel', [BatchController::class, 'cancel'])->name('batches.cancel');
            Route::get('trace', TraceController::class)->name('trace');
        });

        Route::middleware('role:admin')->group(function () {
            Route::post('orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
            Route::controller(NewsletterController::class)->prefix('subscribers')->name('subscribers')->group(function () {
                Route::get('/', 'people');
                Route::post('/', 'add')->name('.add');
                Route::get('download', 'csv')->name('.csv');
                Route::delete('{subscriber}', 'remove')->name('.remove');
            });
            Route::get('insights', [InsightController::class, 'index'])->name('insights');
            Route::post('insights/locate', [InsightController::class, 'locate'])->name('insights.locate');
            Route::get('settings', [SettingsController::class, 'edit'])->name('settings');
            Route::post('settings', [SettingsController::class, 'update'])->name('settings.update');
            Route::post('settings/test-mail', [SettingsController::class, 'testMail'])->name('settings.testmail')->middleware('throttle:6,1');
            Route::get('reports', [ReportController::class, 'index'])->name('reports');
            Route::get('reports/sales.csv', [ReportController::class, 'csv'])->name('reports.csv');
            Route::get('people', [UserController::class, 'index'])->name('users');
            Route::post('people', [UserController::class, 'store'])->name('users.store');
            Route::put('people/{user}', [UserController::class, 'update'])->name('users.update');
        });
    });
});
