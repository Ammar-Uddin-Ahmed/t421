<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Expert registry (F-062): teachers are verified by an administrator against checked credentials before they can
 * teach a group or review content; school (madhhab) joins subject and language as a specialisation; adult learners
 * can rate a teacher who taught them (stars only, no text). Only where a checked document is kept is stored, never
 * the document itself.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tutor_profiles', function (Blueprint $table) {
            $table->string('verification_status', 20)->default('pending')->index();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->string('verification_note', 1000)->nullable();
            $table->string('madhhab', 20)->nullable();
        });

        Schema::create('tutor_credentials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tutor_profile_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 30); // degree | ijazah | certificate | licence | other
            $table->string('title', 200);
            $table->string('issuer', 200)->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->string('status', 20)->default('pending'); // pending | verified | rejected
            $table->string('evidence_location', 500)->nullable(); // where the checked document is kept
            $table->foreignId('checked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('checked_at')->nullable();
            $table->string('note', 1000)->nullable();
            $table->timestamps();
        });

        Schema::create('tutor_ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tutor_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('learner_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('stars');
            $table->timestamps();
            $table->unique(['tutor_id', 'learner_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tutor_ratings');
        Schema::dropIfExists('tutor_credentials');
        Schema::table('tutor_profiles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('verified_by');
            $table->dropColumn(['verification_status', 'verified_at', 'verification_note', 'madhhab']);
        });
    }
};
