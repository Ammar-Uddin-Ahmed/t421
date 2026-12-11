<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * F-104: per-app content scope. A course is shown in Lisan Pro, Lisan Quran or both (App\Enums\AppScope). Existing
 * courses take the app of their track. Religious content already has its own `app` column (null = both apps).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->string('app_scope', 10)->default('both')->after('track_id')->index();
        });

        foreach (['pro', 'quran'] as $code) {
            DB::table('courses')
                ->whereIn('track_id', DB::table('tracks')->where('code', $code)->select('id'))
                ->update(['app_scope' => $code]);
        }
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropIndex(['app_scope']);
            $table->dropColumn('app_scope');
        });
    }
};
