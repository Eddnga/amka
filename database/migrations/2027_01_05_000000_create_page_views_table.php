<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Visitor insights, kept on our own server: no cookies, no outside trackers */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_views', function (Blueprint $t) {
            $t->id();
            $t->string('path');
            $t->string('title', 160)->nullable();
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->string('visitor', 16);                 // an anonymous code that changes every day
            $t->string('ip', 45)->nullable();          // only until the town is found, then emptied
            $t->string('country', 80)->nullable();
            $t->string('country_code', 2)->nullable();
            $t->string('city', 80)->nullable();
            $t->string('referrer', 120)->nullable();
            $t->string('device', 10)->nullable();
            $t->string('browser', 30)->nullable();
            $t->boolean('missing')->default(false);    // a link that went nowhere (404)
            $t->dateTime('created_at')->index();
            $t->index(['visitor', 'created_at']);
            $t->index('ip');
        });
    }

    public function down(): void { Schema::dropIfExists('page_views'); }
};
