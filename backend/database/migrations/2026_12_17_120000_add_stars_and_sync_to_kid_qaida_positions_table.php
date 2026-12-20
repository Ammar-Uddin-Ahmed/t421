<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The Qaida lesson player (kids mode) syncs after offline use: the stars it has won, capped by the answers stored, and
 * the id of the last sync batch, so a batch retried after a lost response is not counted twice.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kid_qaida_positions', function (Blueprint $table) {
            $table->unsignedInteger('stars')->default(0)->after('items_seen');
            $table->string('last_sync_id', 64)->nullable()->after('stars');
        });
    }

    public function down(): void
    {
        Schema::table('kid_qaida_positions', function (Blueprint $table) {
            $table->dropColumn(['stars', 'last_sync_id']);
        });
    }
};
