<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Consent records: who consented, for which child, to which policy version, by which verification method, when,
 * and when it was withdrawn. Rows are never edited: a withdrawal sets withdrawn_at, a new version is a new row.
 * No IP address or device data is stored (data minimisation).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guardian_consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guardian_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('child_profile_id')->constrained('child_profiles')->cascadeOnDelete();
            $table->string('policy_version', 40);
            $table->string('method', 40);                  // email_verified_parent (Phase 1); counsel may require stronger methods per market
            $table->jsonb('declarations');                 // which statements were accepted
            $table->timestamp('guardian_email_verified_at'); // snapshot: proof the address was confirmed at the time
            $table->timestamp('consented_at');
            $table->timestamp('withdrawn_at')->nullable();
            $table->timestamps();

            $table->index(['child_profile_id', 'withdrawn_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guardian_consents');
    }
};
