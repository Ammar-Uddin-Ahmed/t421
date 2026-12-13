<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Translations of the meanings of the Quran often carry the translator's footnotes, marked in the text as [1], [2] ...
 * (QuranEnc's do). They are kept with the ayah, unchanged, so the markers in the translation point at something.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quran_translations', function (Blueprint $table) {
            $table->text('footnotes')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('quran_translations', function (Blueprint $table) {
            $table->dropColumn('footnotes');
        });
    }
};
