<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email')->unique();
            $t->string('password');
            $t->string('role', 20)->default('admin');       // admin, production, cashier
            $t->boolean('active')->default(true);
            $t->timestamp('last_login_at')->nullable();
            $t->rememberToken();
            $t->timestamps();
        });
        Schema::create('settings', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->text('value')->nullable();
            $t->timestamps();
        });
        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });
        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('summary', 300)->nullable();
            $t->text('description')->nullable();
            $t->string('materials_care', 500)->nullable();
            $t->decimal('price', 12, 2);
            $t->decimal('old_price', 12, 2)->nullable();
            $t->json('photos')->nullable();
            $t->boolean('published')->default(false);
            $t->boolean('featured')->default(false);
            $t->boolean('made_to_order')->default(false);   // can be ordered when there is none in stock
            $t->unsignedInteger('low_stock')->default(3);
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
            $t->softDeletes();
        });
        // Every product has at least one of these (size, colour...). Stock is kept here.
        Schema::create('variants', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('name')->default('Standard');
            $t->string('sku', 40)->unique();
            $t->decimal('price', 12, 2)->nullable();        // empty = the product's price
            $t->decimal('stock', 12, 3)->default(0);
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
            $t->softDeletes();
        });
        Schema::create('suppliers', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('phone', 40)->nullable();
            $t->string('email')->nullable();
            $t->string('notes', 500)->nullable();
            $t->timestamps();
        });
        Schema::create('materials', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('unit', 20);
            $t->decimal('stock', 12, 3)->default(0);
            $t->decimal('low_stock', 12, 3)->default(0);
            $t->timestamps();
            $t->softDeletes();
        });
        // The recipe: what one piece needs
        Schema::create('recipe_lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->foreignId('material_id')->constrained();
            $t->decimal('qty', 12, 3);
            $t->unique(['product_id', 'material_id']);
        });
        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->string('number', 20)->unique();
            $t->string('token', 40)->unique();              // the customer's private link; also stops double sends
            $t->string('channel', 10);                      // online, pos
            $t->string('via', 10)->nullable();              // whatsapp, email
            $t->string('status', 12)->default('new');       // new, confirmed, ready, done, cancelled
            $t->string('customer', 120)->nullable();
            $t->string('phone', 40)->nullable();
            $t->string('email')->nullable();
            $t->string('delivery', 10)->default('pickup');  // pickup, delivery
            $t->string('address', 300)->nullable();
            $t->string('note', 1000)->nullable();
            $t->string('staff_note', 1000)->nullable();
            $t->decimal('subtotal', 12, 2);
            $t->decimal('discount', 12, 2)->default(0);
            $t->decimal('delivery_fee', 12, 2)->default(0);
            $t->decimal('total', 12, 2);
            $t->decimal('paid', 12, 2)->default(0);
            $t->decimal('cash_received', 12, 2)->nullable();
            $t->decimal('cost', 12, 2)->default(0);         // what the goods cost to make
            $t->boolean('stock_taken')->default(false);
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamp('closed_at')->nullable();
            $t->timestamps();
            $t->index(['status', 'created_at']);
        });
        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('variant_id')->constrained();
            $t->string('name');
            $t->unsignedInteger('qty');
            $t->decimal('price', 12, 2);
            $t->decimal('cost', 12, 2)->default(0);
        });
        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->string('method', 12);                       // cash, mpesa, card, bank
            $t->decimal('amount', 12, 2);                   // negative = given back
            $t->string('reference', 60)->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });
        Schema::create('batches', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();
            $t->foreignId('variant_id')->constrained();
            $t->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedInteger('planned');
            $t->unsignedInteger('good')->nullable();
            $t->unsignedInteger('rejected')->nullable();
            $t->string('status', 12)->default('planned');   // planned, active, done, cancelled
            $t->string('stage', 60)->nullable();
            $t->string('team', 120)->nullable();
            $t->date('due_on')->nullable();
            $t->decimal('material_cost', 12, 2)->default(0);
            $t->decimal('labour_cost', 12, 2)->default(0);
            $t->decimal('other_cost', 12, 2)->default(0);
            $t->string('note', 1000)->nullable();
            $t->timestamp('started_at')->nullable();
            $t->timestamp('finished_at')->nullable();
            $t->timestamps();
        });
        Schema::create('batch_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('batch_id')->constrained()->cascadeOnDelete();
            $t->string('title', 160);
            $t->string('note', 1000)->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });
        // A lot is one delivery of a material, or one finished batch of a product. Stock is used oldest lot first,
        // which is what links a sale back to its batch, the materials in it and the supplier.
        Schema::create('lots', function (Blueprint $t) {
            $t->id();
            $t->morphs('item');
            $t->decimal('qty', 12, 3);
            $t->decimal('remaining', 12, 3);
            $t->decimal('unit_cost', 12, 4)->default(0);
            $t->foreignId('batch_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $t->string('reference', 120)->nullable();
            $t->date('received_on');
            $t->timestamps();
        });
        Schema::create('movements', function (Blueprint $t) {
            $t->id();
            $t->morphs('item');
            $t->foreignId('lot_id')->constrained();
            $t->decimal('qty', 12, 3);                      // + in, - out
            $t->decimal('unit_cost', 12, 4)->default(0);
            $t->string('reason', 20);
            $t->nullableMorphs('ref');
            $t->string('note', 300)->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['movements', 'lots', 'batch_events', 'batches', 'payments', 'order_items', 'orders', 'recipe_lines', 'materials', 'suppliers', 'variants', 'products', 'categories', 'settings', 'users'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
