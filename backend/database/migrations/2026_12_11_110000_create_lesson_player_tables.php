<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lesson player (F-105) for both apps: chapters, captions (English and Arabic; a machine-made track is a DRAFT until a
 * person checks it), vocabulary, resume position, and who reviewed the lesson (F-039). DEMO lessons are flagged and
 * never shown as real teaching content.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lessons', function (Blueprint $table) {
            $table->boolean('is_demo')->default(false);
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
        });

        Schema::create('lesson_chapters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('starts_at'); // seconds from the start of the video
            $table->string('title_en', 150);
            $table->string('title_ar', 150)->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
        });

        Schema::create('lesson_captions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $table->string('locale', 5); // en | ar
            $table->longText('vtt'); // WebVTT
            $table->boolean('is_draft')->default(true); // machine-made or unchecked: shown as DRAFT
            $table->timestamps();
            $table->unique(['lesson_id', 'locale']);
        });

        Schema::create('lesson_vocabulary', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $table->string('term_ar', 150);
            $table->string('transliteration', 150)->nullable();
            $table->string('meaning_en', 200);
            $table->string('meaning_ar', 200)->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
        });

        Schema::create('lesson_positions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('seconds');
            $table->timestamp('updated_at')->nullable();
            $table->unique(['user_id', 'lesson_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lesson_positions');
        Schema::dropIfExists('lesson_vocabulary');
        Schema::dropIfExists('lesson_captions');
        Schema::dropIfExists('lesson_chapters');
        Schema::table('lessons', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropColumn(['is_demo', 'reviewed_at']);
        });
    }
};
