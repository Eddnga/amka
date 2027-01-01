<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $t) {
            $t->id();
            $t->string('title', 160);
            $t->string('slug', 180)->unique();
            $t->string('intro', 300)->nullable();
            $t->mediumText('body');                       // cleaned HTML from Summernote, see App\Support\Html
            $t->string('photo')->nullable();
            $t->string('byline', 120)->nullable();        // who it says wrote it, when not the shop
            $t->boolean('live')->default(false);
            $t->dateTime('goes_live_at')->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
            $t->index(['live', 'goes_live_at']);
        });
    }

    public function down(): void { Schema::dropIfExists('posts'); }
};
