<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * AI tutor (F-060, F-037) and its moderation (F-093, docs/research/43):
 * - ai_conversations / ai_messages: what a learner keeps and can delete.
 * - ai_flags: blocked inputs, withheld outputs and reported answers, for Admin > Safety. The text is encrypted and
 *   erased after lisan.ai.flagged_message_retention_days.
 * - ai_decision_logs: one row per exchange with decision codes, retrieval ids, check results and latency. No text.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('mode', 20); // islamic (F-060) | arabic (F-037)
            $table->string('app', 10)->nullable(); // pro | quran | combined
            $table->string('scenario', 40)->nullable(); // roleplay scenario key (arabic mode)
            $table->string('title', 200);
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'last_message_at']);
        });

        Schema::create('ai_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ai_conversation_id')->constrained()->cascadeOnDelete();
            $table->string('role', 10); // user | assistant
            $table->text('content')->nullable(); // encrypted; null when blocked, refused or withheld
            $table->string('status', 20); // sent | blocked | answered | refused | withheld
            $table->string('reason', 40)->nullable(); // refusal or block code
            $table->json('citations')->nullable();
            $table->json('extra')->nullable(); // roleplay translation and hint, fiqh notice
            $table->boolean('personal_data_removed')->default(false);
            $table->timestamps();
        });

        Schema::create('ai_flags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('ai_conversation_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('ai_message_id')->nullable()->constrained()->nullOnDelete();
            $table->string('stage', 10); // input | output | report
            $table->string('category', 40);
            $table->string('mode', 20)->nullable();
            $table->text('text')->nullable(); // encrypted
            $table->timestamp('text_purged_at')->nullable();
            $table->text('note')->nullable(); // the learner's note on a report
            $table->string('status', 20)->default('pending')->index(); // pending | actioned | dismissed
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamps();
        });

        Schema::create('ai_decision_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('ai_conversation_id')->nullable()->constrained()->nullOnDelete();
            $table->string('mode', 20);
            $table->string('decision', 40)->index();
            $table->json('checks')->nullable();
            $table->json('retrieval_ids')->nullable();
            $table->string('model', 60)->nullable();
            $table->unsignedInteger('input_tokens')->nullable();
            $table->unsignedInteger('output_tokens')->nullable();
            $table->unsignedInteger('latency_ms')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        foreach (['ai_decision_logs', 'ai_flags', 'ai_messages', 'ai_conversations'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
