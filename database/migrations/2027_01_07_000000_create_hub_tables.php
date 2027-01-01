<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The designer hub: fashion designers who work at Amka and pay by the day, month or year */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('designers', function (Blueprint $t) {
            $t->id();
            $t->string('name', 120);
            $t->string('phone', 40)->nullable();
            $t->string('email', 160)->nullable();
            $t->string('craft', 120)->nullable();           // bridal, kitenge, leather
            $t->string('notes', 1000)->nullable();
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        Schema::create('hub_plans', function (Blueprint $t) {
            $t->id();
            $t->string('name', 80);
            $t->string('period', 5);                        // day, month, year
            $t->decimal('price', 12, 2);
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        // A month or a year that was booked. The price is copied, so a new price never changes an old booking.
        Schema::create('hub_stays', function (Blueprint $t) {
            $t->id();
            $t->foreignId('designer_id')->constrained();
            $t->string('name', 80);
            $t->string('period', 5);
            $t->decimal('price', 12, 2);
            $t->date('starts_on');
            $t->date('ends_on');                            // the last day, included
            $t->timestamp('cancelled_at')->nullable();
            $t->timestamps();
            $t->index(['designer_id', 'ends_on']);
        });
        Schema::create('hub_visits', function (Blueprint $t) {
            $t->id();
            $t->foreignId('designer_id')->constrained();
            $t->date('day')->index();
            $t->dateTime('in_at');
            $t->dateTime('out_at')->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });
        // Everything a designer has to pay for
        Schema::create('hub_charges', function (Blueprint $t) {
            $t->id();
            $t->foreignId('designer_id')->constrained();
            $t->string('kind', 10);                         // day, stay, material, other
            $t->string('what', 200);
            $t->decimal('amount', 12, 2);
            $t->date('charged_on')->index();
            $t->foreignId('stay_id')->nullable()->constrained('hub_stays')->nullOnDelete();
            $t->foreignId('material_id')->nullable()->constrained()->nullOnDelete();
            $t->decimal('qty', 12, 3)->nullable();          // what the designer kept, after anything brought back
            $t->decimal('unit_price', 12, 2)->nullable();
            $t->decimal('cost', 12, 2)->default(0);         // what that material cost Amka
            $t->timestamp('cancelled_at')->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
            $t->index(['designer_id', 'kind', 'charged_on']);
        });
        Schema::create('hub_payments', function (Blueprint $t) {
            $t->id();
            $t->string('number', 24)->unique();
            $t->foreignId('designer_id')->constrained();
            $t->decimal('amount', 12, 2);
            $t->string('method', 10);
            $t->string('reference', 80)->nullable();
            $t->timestamp('cancelled_at')->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });
        // Material that belongs to the designer and is kept here. Never part of Amka's stock.
        Schema::create('hub_goods', function (Blueprint $t) {
            $t->id();
            $t->foreignId('designer_id')->constrained();
            $t->string('name', 160);
            $t->string('unit', 20)->default('metres');
            $t->decimal('qty', 12, 3)->default(0);
            $t->timestamps();
        });
        Schema::create('hub_good_moves', function (Blueprint $t) {
            $t->id();
            $t->foreignId('good_id')->constrained('hub_goods');
            $t->string('reason', 10);                       // brought, used, home
            $t->decimal('qty', 12, 3);                      // + in, - out
            $t->decimal('left', 12, 3);
            $t->string('note', 300)->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['hub_good_moves', 'hub_goods', 'hub_payments', 'hub_charges', 'hub_visits', 'hub_stays', 'hub_plans', 'designers'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
