<?php

use App\Enums\AgeBand;
use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 1: store an age band, not a full date of birth.
 *
 * NON-DESTRUCTIVE. This migration only ADDS `age_band` and fills it from any existing `date_of_birth`. The
 * `date_of_birth` column and its data are left untouched. Dropping that column is a separate step that needs the
 * owner's approval (listed in the Phase 1 handover note): after approval, a later migration should
 * null the column, then drop it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_profiles', function (Blueprint $table) {
            $table->string('age_band', 10)->nullable()->after('arabic_level');
        });

        DB::table('student_profiles')->whereNotNull('date_of_birth')->orderBy('id')->chunkById(200, function ($rows): void {
            foreach ($rows as $row) {
                $band = AgeBand::fromBirthDate(Carbon::parse($row->date_of_birth));
                if ($band !== null) {
                    DB::table('student_profiles')->where('id', $row->id)->update(['age_band' => $band->value]);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('student_profiles', function (Blueprint $table) {
            $table->dropColumn('age_band');
        });
    }
};
