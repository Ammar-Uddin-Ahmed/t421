<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A submitted Qaida set can come from a computer voice instead of a tutor: no tutor, and the voice's name. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('qaida_recording_submissions', function (Blueprint $table) {
            $table->foreignId('tutor_id')->nullable()->change();
            $table->string('voice', 120)->nullable()->after('tutor_id');
        });
    }

    public function down(): void
    {
        Schema::table('qaida_recording_submissions', function (Blueprint $table) {
            $table->dropColumn('voice');
            $table->foreignId('tutor_id')->nullable(false)->change();
        });
    }
};
