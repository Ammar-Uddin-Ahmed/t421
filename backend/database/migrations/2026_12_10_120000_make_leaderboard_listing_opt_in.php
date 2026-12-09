<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * F-081: appearing on the leaderboard becomes opt-in. New profiles start unlisted, and existing profiles are reset to
 * unlisted because the old default (listed) was never an active choice and no record shows who chose it.
 * Learners can opt in again from their account. Rolling back restores the old default only, not the old values.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_profiles', function (Blueprint $table) {
            $table->boolean('show_on_leaderboard')->default(false)->change();
        });

        DB::table('student_profiles')->update(['show_on_leaderboard' => false]);
    }

    public function down(): void
    {
        Schema::table('student_profiles', function (Blueprint $table) {
            $table->boolean('show_on_leaderboard')->default(true)->change();
        });
    }
};
