<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** D-9: switching on a child-facing flag in a live environment records counsel's sign-off as well as the owner's approval. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('feature_flag_audits', function (Blueprint $table) {
            $table->string('counsel_reference', 200)->nullable()->after('approval_reference');
        });
    }

    public function down(): void
    {
        Schema::table('feature_flag_audits', function (Blueprint $table) {
            $table->dropColumn('counsel_reference');
        });
    }
};
