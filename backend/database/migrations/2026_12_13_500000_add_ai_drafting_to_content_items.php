<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Draft with AI" (F-063): the AI writes a first draft of a lesson, explanation, story or quiz from approved texts only;
 * scholars review it like any other item.
 * - content_items.ai_draft: how an AI draft was made (kind, topic, model, the approved items it is based on, who asked).
 *   Null for content written by people.
 * - content_items.ai_checks: the automatic checks on the current text (quotations, citations, grades, ruling wording,
 *   reading level, safety, languages). An AI draft cannot be sent for review until they pass.
 * - content_draft_requests: one row per requested draft, so the admin can follow it (queued, done, failed).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('content_items', function (Blueprint $table) {
            $table->json('ai_draft')->nullable();
            $table->json('ai_checks')->nullable();
        });

        Schema::create('content_draft_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('kind', 20); // explanation | story | lesson | quiz
            $table->string('area', 40); // App\Enums\ContentArea
            $table->string('topic', 200);
            $table->string('audience', 20)->default('all');
            $table->string('app', 10)->nullable(); // quran | pro | null (both)
            $table->json('languages'); // ["en", "ar", "ur"]
            $table->json('based_on'); // content item ids, in citation order [1], [2], ...
            $table->string('status', 20)->default('queued')->index(); // queued | done | failed
            $table->foreignId('content_item_id')->nullable()->constrained()->nullOnDelete();
            $table->string('error', 300)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_draft_requests');
        Schema::table('content_items', function (Blueprint $table) {
            $table->dropColumn(['ai_draft', 'ai_checks']);
        });
    }
};
