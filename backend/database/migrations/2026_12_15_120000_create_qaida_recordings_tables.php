<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Qaida recordings made by a tutor in the tutor panel (F-013). A tutor records each Qaida item (one clip per item key,
 * re-recording replaces it), then submits the set: the clips are frozen into a submission and proposed to the board
 * as a qaida_audio content source. Only an approved, licensed source is published to the kids Qaida player.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qaida_recordings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tutor_id')->constrained('users')->cascadeOnDelete();
            $table->string('item_key', 40);
            $table->string('path', 300); // private disk
            $table->unsignedInteger('duration_ms')->nullable();
            $table->timestamps();
            $table->unique(['tutor_id', 'item_key']);
        });

        Schema::create('qaida_recording_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tutor_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('content_source_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('item_count');
            $table->json('clips'); // item_key => frozen private-disk path
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qaida_recording_submissions');
        Schema::dropIfExists('qaida_recordings');
    }
};
