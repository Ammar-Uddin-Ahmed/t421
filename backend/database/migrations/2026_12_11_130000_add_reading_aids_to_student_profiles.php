<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** F-044 transliteration aid and F-045 tashkeel (vowel marks): both shown by default; a learner can hide either one. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_profiles', function (Blueprint $table) {
            $table->boolean('show_transliteration')->default(true);
            $table->boolean('show_tashkeel')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('student_profiles', function (Blueprint $table) {
            $table->dropColumn(['show_transliteration', 'show_tashkeel']);
        });
    }
};
