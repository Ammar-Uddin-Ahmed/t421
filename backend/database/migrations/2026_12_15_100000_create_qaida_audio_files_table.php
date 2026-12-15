<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Qaida audio (F-013): one approved recording per Qaida item, matched by the item's key (for example
 * "short_vowels.02"). Imported only from a board-approved, licensed content source of kind qaida_audio.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qaida_audio_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quran_edition_id')->constrained()->cascadeOnDelete();
            $table->string('item_key', 40);
            $table->string('url', 500);
            $table->unsignedInteger('duration_ms')->nullable();
            $table->char('checksum', 64)->nullable();
            $table->unique(['quran_edition_id', 'item_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qaida_audio_files');
    }
};
