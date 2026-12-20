<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Quran text and surah metadata. Both tables are read-only for the application: rows are written only by
 * `php artisan quran:import`, which stores the Tanzil file verbatim. Metadata columns are nullable because the
 * importer fills only the fields actually present in Tanzil's quran-data.xml.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quran_ayat', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('surah');
            $table->unsignedSmallInteger('ayah');
            $table->text('text');
            $table->text('bismillah')->nullable();
            $table->string('source');
            $table->string('source_version')->nullable();
            $table->string('file_checksum', 64);
            $table->timestamp('imported_at');
            $table->unique(['surah', 'ayah']);
        });

        Schema::create('quran_surahs', function (Blueprint $table) {
            $table->unsignedSmallInteger('surah')->unique();
            $table->unsignedSmallInteger('ayah_count');
            $table->string('name_ar')->nullable();
            $table->string('name_transliteration')->nullable();
            $table->string('name_en')->nullable();
            $table->string('revelation_type')->nullable();
            $table->unsignedSmallInteger('revelation_order')->nullable();
            $table->unsignedSmallInteger('rukus')->nullable();
            $table->string('source');
            $table->string('source_version')->nullable();
            $table->string('file_checksum', 64);
            $table->timestamp('imported_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quran_surahs');
        Schema::dropIfExists('quran_ayat');
    }
};
