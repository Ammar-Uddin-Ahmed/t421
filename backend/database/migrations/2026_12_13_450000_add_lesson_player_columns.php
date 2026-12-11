<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F-105 lesson player: chapters and WebVTT caption files on each lesson (next to transcript_en/transcript_ar from
 * 2026_12_12_000000), and the place in the video each learner reached, so the player can resume.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lessons', function (Blueprint $table) {
            $table->json('chapters')->nullable();               // [{start_seconds, title_en, title_ar}]
            $table->string('captions_en_path')->nullable();     // WebVTT on the public disk, uploaded by an admin
            $table->string('captions_ar_path')->nullable();
        });

        Schema::create('lesson_playback_positions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position_seconds');
            $table->timestamp('updated_at');
            $table->unique(['enrollment_id', 'lesson_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lesson_playback_positions');
        Schema::table('lessons', function (Blueprint $table) {
            $table->dropColumn(['chapters', 'captions_en_path', 'captions_ar_path']);
        });
    }
};
