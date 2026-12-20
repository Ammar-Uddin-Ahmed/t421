<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Quran app study tools. Data tables (translations, tafsir, word by word, recitation manifests, mushaf layout, tajweed
 * annotation, riwaya text) are written only by the `quran:import-*` commands, from an edition whose content source the
 * board approved and whose licence is confirmed in writing (owner decision 6). Everything starts empty.
 * Learner tables: bookmarks and notes (F-012), and the memorisation tracker and test log (F-019, F-021).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quran_editions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_source_id')->constrained()->restrictOnDelete();
            $table->string('kind', 30)->index(); // App\Enums\QuranDataKind
            $table->string('code', 60)->unique();
            $table->string('name', 200);
            $table->string('language', 10)->nullable();
            $table->string('riwaya', 60)->nullable(); // e.g. hafs, warsh (riwaya text and layouts)
            $table->string('script', 60)->nullable(); // e.g. madani, indopak
            $table->char('file_checksum', 64);
            $table->unsignedInteger('row_count')->default(0);
            $table->foreignId('imported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('imported_at');
            $table->timestamps();
        });

        Schema::create('quran_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quran_edition_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('surah');
            $table->unsignedSmallInteger('ayah');
            $table->text('text');
            $table->unique(['quran_edition_id', 'surah', 'ayah']);
        });

        Schema::create('quran_tafsir_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quran_edition_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('surah');
            $table->unsignedSmallInteger('ayah_from');
            $table->unsignedSmallInteger('ayah_to');
            $table->string('level', 10); // short | detailed
            $table->text('text');
            $table->index(['quran_edition_id', 'surah', 'ayah_from']);
        });

        Schema::create('quran_words', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quran_edition_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('surah');
            $table->unsignedSmallInteger('ayah');
            $table->unsignedSmallInteger('position');
            $table->string('text_ar', 120);
            $table->string('transliteration', 120)->nullable();
            $table->string('meaning', 300);
            $table->string('root', 20)->nullable();
            $table->string('lemma', 60)->nullable();
            $table->string('grammar', 300)->nullable();
            $table->unique(['quran_edition_id', 'surah', 'ayah', 'position']);
        });

        Schema::create('quran_recitation_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quran_edition_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('surah');
            $table->unsignedSmallInteger('ayah');
            $table->string('url', 500);
            $table->unsignedInteger('duration_ms')->nullable();
            $table->char('checksum', 64)->nullable();
            $table->unique(['quran_edition_id', 'surah', 'ayah']);
        });

        Schema::create('quran_mushaf_pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quran_edition_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('page');
            $table->unsignedSmallInteger('surah');
            $table->unsignedSmallInteger('ayah_from');
            $table->unsignedSmallInteger('ayah_to');
            $table->index(['quran_edition_id', 'page']);
        });

        Schema::create('quran_tajweed_marks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quran_edition_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('surah');
            $table->unsignedSmallInteger('ayah');
            $table->unsignedSmallInteger('start'); // code point offset in the Tanzil ayah text
            $table->unsignedSmallInteger('length');
            $table->string('rule', 30);
            $table->index(['quran_edition_id', 'surah', 'ayah']);
        });

        Schema::create('quran_riwaya_ayat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quran_edition_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('surah');
            $table->unsignedSmallInteger('ayah');
            $table->text('text');
            $table->unique(['quran_edition_id', 'surah', 'ayah']);
        });

        Schema::create('quran_bookmarks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('surah');
            $table->unsignedSmallInteger('ayah');
            $table->string('note', 1000)->nullable(); // adults and teens only; never stored for a child account
            $table->timestamps();
            $table->unique(['user_id', 'surah', 'ayah']);
        });

        // One learner per row: a learner account (user_id) or a guardian-managed child profile (child_profile_id).
        Schema::create('hifz_surahs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('child_profile_id')->nullable()->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('surah');
            $table->unsignedSmallInteger('memorised_to'); // last ayah memorised, from ayah 1
            $table->decimal('ease', 4, 2)->default(2.5);
            $table->unsignedSmallInteger('interval_days')->default(1);
            $table->unsignedSmallInteger('repetitions')->default(0);
            $table->unsignedSmallInteger('lapses')->default(0);
            $table->date('due_on');
            $table->timestamp('last_reviewed_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'surah']);
            $table->unique(['child_profile_id', 'surah']);
        });

        Schema::create('hifz_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('child_profile_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('mode', 20); // hidden | random_start | review
            $table->unsignedSmallInteger('surah');
            $table->unsignedSmallInteger('ayah')->nullable();
            $table->string('grade', 10); // again | hard | good | easy
            $table->timestamp('created_at')->useCurrent();
            $table->index(['user_id', 'surah']);
            $table->index(['child_profile_id', 'surah']);
        });
    }

    public function down(): void
    {
        foreach (['hifz_attempts', 'hifz_surahs', 'quran_bookmarks', 'quran_riwaya_ayat', 'quran_tajweed_marks', 'quran_mushaf_pages', 'quran_recitation_files', 'quran_words', 'quran_tafsir_entries', 'quran_translations', 'quran_editions'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
