<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * D-8: hidden messages are purged after 90 days but reports are kept for 12 months, so a report must survive its
 * message. The link becomes nullable and is cleared when the message is purged; the report keeps its reason, note
 * and decision, never the message text.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('message_reports', function (Blueprint $table) {
            $table->dropForeign(['message_id']);
        });
        Schema::table('message_reports', function (Blueprint $table) {
            $table->foreignId('message_id')->nullable()->change();
            $table->foreign('message_id')->references('id')->on('messages')->nullOnDelete();
            $table->timestamp('message_purged_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('message_reports', function (Blueprint $table) {
            $table->dropForeign(['message_id']);
            $table->dropColumn('message_purged_at');
        });
        Schema::table('message_reports', function (Blueprint $table) {
            $table->foreign('message_id')->references('id')->on('messages')->cascadeOnDelete();
        });
    }
};
