<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** F-062: a credential can expire (a teaching licence, say); a teacher whose checked credentials have all expired lapses. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tutor_credentials', function (Blueprint $table) {
            $table->date('expires_on')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('tutor_credentials', function (Blueprint $table) {
            $table->dropIndex(['expires_on']);
            $table->dropColumn('expires_on');
        });
    }
};
