<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F-110 expert booking: an expert (a teacher) publishes times they are free, an adult learner requests one with a short
 * topic, and the expert confirms or declines. Free for now (owner, 2026-12-10: no prices until F-098). A confirmed
 * booking gets its own video room from the live provider. Child accounts can never book.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expert_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expert_id')->constrained('users')->cascadeOnDelete();
            // pro or quran; null offers the time in both apps.
            $table->string('app', 10)->nullable();
            $table->timestamp('starts_at');
            $table->unsignedSmallInteger('duration_minutes')->default(30);
            // open, held (a request is waiting), booked, cancelled
            $table->string('status', 12)->default('open');
            $table->timestamps();
            $table->unique(['expert_id', 'starts_at']);
            $table->index(['status', 'starts_at']);
        });

        Schema::create('expert_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expert_slot_id')->constrained()->cascadeOnDelete();
            $table->foreignId('learner_id')->constrained('users')->cascadeOnDelete();
            $table->string('topic', 500);
            // requested, confirmed, declined, cancelled
            $table->string('status', 12)->default('requested');
            $table->string('decline_reason', 500)->nullable();
            $table->string('room_name')->nullable();
            $table->string('join_url')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['learner_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expert_bookings');
        Schema::dropIfExists('expert_slots');
    }
};
