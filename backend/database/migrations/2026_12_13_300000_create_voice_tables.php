<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Speech and voice (F-016, F-017, F-036) and voice data handling (F-091).
 * - voice_recordings: one learner recording. The audio file is on the private disk, encrypted at rest; the transcript
 *   is an encrypted column. Every row has an expiry (lisan.speech.retention_days) and is purged daily.
 * - voice_submissions: the teacher inbox. A learner sends a recording to their cohort tutor, who listens, scores and
 *   comments. The feedback survives the audio purge (voice_recording_id is cleared, audio_purged_at set).
 * - voice_consents: opt-in to the third-party speech service (adults), and the place a parent's consent for a child
 *   account would be recorded (guardian_id). No parent-to-learner-account link exists yet, so no parent row is written.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('voice_recordings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20); // recitation | phrase
            $table->unsignedSmallInteger('surah')->nullable();
            $table->unsignedSmallInteger('ayah_from')->nullable();
            $table->unsignedSmallInteger('ayah_to')->nullable();
            $table->foreignId('phrase_variant_id')->nullable()->constrained()->nullOnDelete();
            $table->string('disk', 30);
            $table->string('path', 255);
            $table->string('mime', 80);
            $table->unsignedInteger('size_bytes');
            $table->unsignedInteger('duration_ms')->nullable();
            $table->boolean('encrypted')->default(true);
            $table->text('transcript')->nullable(); // encrypted cast
            $table->boolean('sent_to_speech_service')->default(false);
            $table->json('check_result')->nullable();
            $table->unsignedTinyInteger('accuracy_score')->nullable();
            $table->unsignedTinyInteger('fluency_score')->nullable();
            $table->timestamp('checked_at')->nullable();
            $table->timestamp('expires_at')->index();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('voice_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('voice_recording_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cohort_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tutor_id')->constrained('users')->cascadeOnDelete();
            $table->string('kind', 20);
            $table->string('reference', 120); // "2:255" or the phrase meaning, for the inbox list
            $table->text('note')->nullable();
            $table->string('status', 20)->default('submitted'); // submitted | reviewed
            $table->unsignedTinyInteger('teacher_score')->nullable(); // tajweed (recitation) or pronunciation (phrase), 0-100
            $table->text('feedback')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('audio_purged_at')->nullable();
            $table->timestamps();
            $table->index(['tutor_id', 'status']);
        });

        Schema::create('voice_consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('guardian_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->string('scope', 30); // transcription | recording
            $table->timestamp('given_at');
            $table->timestamp('withdrawn_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'scope', 'withdrawn_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voice_submissions');
        Schema::dropIfExists('voice_recordings');
        Schema::dropIfExists('voice_consents');
    }
};
