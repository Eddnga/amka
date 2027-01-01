<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscribers', function (Blueprint $t) {
            $t->id();
            $t->string('email', 160)->unique();
            $t->string('token', 40)->unique();              // in their unsubscribe link
            $t->string('source', 60)->nullable();
            $t->timestamp('left_at')->nullable();           // unsubscribed
            $t->timestamps();
        });
        Schema::create('newsletters', function (Blueprint $t) {
            $t->id();
            $t->string('subject', 160);
            $t->string('intro', 200)->nullable();           // the line shown next to the subject in the inbox
            $t->mediumText('body');
            $t->string('photo')->nullable();
            $t->string('status', 10)->default('draft');     // draft, sending, sent
            $t->timestamp('started_at')->nullable();
            $t->timestamp('sent_at')->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });
        // One line for each person a newsletter goes to, so nobody gets it twice
        Schema::create('newsletter_sends', function (Blueprint $t) {
            $t->id();
            $t->foreignId('newsletter_id')->constrained()->cascadeOnDelete();
            $t->foreignId('subscriber_id')->constrained()->cascadeOnDelete();
            $t->string('status', 10)->default('waiting');   // waiting, sent, failed, skipped
            $t->unsignedTinyInteger('tries')->default(0);
            $t->timestamp('sent_at')->nullable()->index();
            $t->unique(['newsletter_id', 'subscriber_id']);
            $t->index(['newsletter_id', 'status']);
        });
    }

    public function down(): void
    {
        foreach (['newsletter_sends', 'newsletters', 'subscribers'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
