<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PENDING, NOT RUN. Drops student_profiles.date_of_birth (data minimisation: the age band replaces it).
 * Approved by the owner on 9 Dec 2026 as a separate later step. This file sits outside database/migrations on purpose,
 * so `php artisan migrate` never picks it up. Before moving it into database/migrations in ANY environment:
 *   1. `php artisan lisan:check-age-bands` must pass on that environment.
 *   2. A full database backup must be taken and a restore checked.
 * The drop is irreversible: down() restores the empty column, not the data.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_profiles', function (Blueprint $table) {
            $table->dropColumn('date_of_birth');
        });
    }

    public function down(): void
    {
        Schema::table('student_profiles', function (Blueprint $table) {
            $table->date('date_of_birth')->nullable();
        });
    }
};
