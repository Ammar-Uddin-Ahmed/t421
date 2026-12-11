<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Offline packs (F-096): learner events recorded on the phone while offline and sent later. The client id (a UUID made
 * on the phone) is the idempotency key, so an event sent twice is applied once (file 23, section 5).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offline_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('client_id');
            $table->string('type', 40);
            $table->json('payload');
            $table->timestamp('occurred_at');
            // applied, blocked, rejected
            $table->string('result', 20);
            $table->string('message', 255)->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'client_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offline_events');
    }
};
