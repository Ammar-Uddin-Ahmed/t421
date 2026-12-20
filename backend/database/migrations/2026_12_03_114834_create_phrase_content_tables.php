<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phrase content for the speaking lesson: a phrase per lesson, one variant per accent (with its reviewer),
 * word-by-word glosses, and the reviewer flag on tutor profiles. Nothing is published without a reviewer.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lesson_phrases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->string('meaning_en');
            $table->string('meaning_ar')->nullable();
            $table->text('tip_en')->nullable();
            $table->text('tip_ar')->nullable();
            $table->timestamps();
            $table->index(['lesson_id', 'sort']);
        });

        Schema::create('phrase_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lesson_phrase_id')->constrained()->cascadeOnDelete();
            $table->foreignId('dialect_id')->constrained()->restrictOnDelete();
            $table->string('text_ar');
            $table->string('transliteration')->nullable();
            $table->string('audio_path')->nullable();
            $table->string('status', 12)->default('draft');   // draft | in_review | published
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reviewer_credential_en')->nullable();
            $table->string('reviewer_credential_ar')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->unique(['lesson_phrase_id', 'dialect_id']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE phrase_variants ADD CONSTRAINT phrase_variants_published_needs_reviewer
                CHECK (status <> 'published' OR (reviewed_by IS NOT NULL AND reviewed_at IS NOT NULL))");
        }

        Schema::create('phrase_words', function (Blueprint $table) {
            $table->id();
            $table->foreignId('phrase_variant_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('text_ar')->nullable();
            $table->string('gloss_en');
            $table->string('gloss_ar')->nullable();
            $table->timestamps();
            $table->unique(['phrase_variant_id', 'position']);
        });

        Schema::table('tutor_profiles', function (Blueprint $table) {
            $table->boolean('is_content_reviewer')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('tutor_profiles', function (Blueprint $table) {
            $table->dropColumn('is_content_reviewer');
        });

        Schema::dropIfExists('phrase_words');
        Schema::dropIfExists('phrase_variants');
        Schema::dropIfExists('lesson_phrases');
    }
};
