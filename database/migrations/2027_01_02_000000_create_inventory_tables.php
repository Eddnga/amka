<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The store: tools, equipment and supplies, who took what, and what has to come back (after CHED Ops) */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_items', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('code', 60)->nullable()->unique();      // for the scanner
            $t->string('category', 60)->nullable();
            $t->string('unit', 20)->default('pcs');
            $t->decimal('quantity', 12, 2)->default(0);        // in the store now
            $t->decimal('low_level', 12, 2)->default(0);       // warn at or below this, 0 = never
            $t->decimal('unit_cost', 12, 2)->nullable();
            $t->boolean('returnable')->default(false);         // tools and machines that must come back
            $t->string('location', 120)->nullable();
            $t->string('notes', 1000)->nullable();
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        Schema::create('inventory_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('item_id')->constrained('inventory_items');
            $t->decimal('quantity', 12, 2);
            $t->foreignId('user_id')->constrained();
            $t->string('reason', 300)->nullable();
            $t->date('needed_by')->nullable();
            $t->string('status', 12)->default('waiting');      // waiting, issued, declined, cancelled
            $t->string('reply', 300)->nullable();
            $t->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('handled_at')->nullable();
            $t->timestamps();
            $t->index('status');
        });
        // One visit to the store desk: who took, or brought back, what
        Schema::create('inventory_slips', function (Blueprint $t) {
            $t->id();
            $t->string('number', 24)->unique();
            $t->string('direction', 4);                        // out, back
            $t->foreignId('person_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('name', 120);                           // also kept for people without a sign-in
            $t->string('phone', 40)->nullable();
            $t->string('note', 300)->nullable();
            $t->longText('signature')->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();    // who logged it
            $t->timestamps();
        });
        Schema::create('inventory_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('item_id')->constrained('inventory_items');
            $t->string('type', 12);                            // received, issued, returned, count
            $t->decimal('quantity', 12, 2);                    // + into the store, - out of it
            $t->decimal('balance', 12, 2);                     // in the store after this
            $t->foreignId('slip_id')->nullable()->constrained('inventory_slips')->nullOnDelete();
            $t->string('holder', 140)->nullable()->index();    // "u:5" a person who signs in, "n:mary" anyone else
            $t->date('due_back')->nullable();
            $t->string('reference', 120)->nullable();
            $t->string('note', 300)->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
            $t->index(['item_id', 'type']);
        });
    }

    public function down(): void
    {
        foreach (['inventory_movements', 'inventory_slips', 'inventory_requests', 'inventory_items'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
