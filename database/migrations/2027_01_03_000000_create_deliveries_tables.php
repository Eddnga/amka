<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Deliveries: several items or materials received together, with their delivery note, invoice and other papers */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deliveries', function (Blueprint $t) {
            $t->id();
            $t->string('number', 24)->unique();
            $t->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $t->date('received_on');
            $t->string('note', 300)->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });
        Schema::create('papers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('delivery_id')->constrained('deliveries');
            $t->string('kind', 12);                             // note, invoice, receipt, order, other
            $t->string('number', 80)->nullable()->index();
            $t->string('file');                                 // in storage/app/private, never public
            $t->string('mime', 60);
            $t->unsignedInteger('size');
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });
        Schema::table('lots', fn (Blueprint $t) => $t->foreignId('delivery_id')->nullable()->constrained('deliveries')->nullOnDelete());
        Schema::table('inventory_movements', function (Blueprint $t) {
            $t->foreignId('delivery_id')->nullable()->constrained('deliveries')->nullOnDelete();
            $t->decimal('cost', 12, 2)->nullable();             // paid for this line
        });
    }

    public function down(): void
    {
        Schema::table('inventory_movements', function (Blueprint $t) {
            $t->dropConstrainedForeignId('delivery_id');
            $t->dropColumn('cost');
        });
        Schema::table('lots', fn (Blueprint $t) => $t->dropConstrainedForeignId('delivery_id'));
        Schema::dropIfExists('papers');
        Schema::dropIfExists('deliveries');
    }
};
