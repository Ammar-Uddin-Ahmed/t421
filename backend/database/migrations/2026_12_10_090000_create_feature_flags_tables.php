<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Server-controlled feature flags (F-103). Each environment has its own database, so a row is per environment.
 * A row with app = null applies to all apps; a row for one app ('pro' or 'quran') can only turn that app OFF.
 * Every change is written to feature_flag_audits; audit rows are never updated or deleted by the app.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feature_flags', function (Blueprint $table) {
            $table->id();
            $table->string('key', 60);
            $table->string('app', 20)->nullable(); // null = all apps
            $table->boolean('enabled');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['key', 'app']);
        });

        Schema::create('feature_flag_audits', function (Blueprint $table) {
            $table->id();
            $table->string('key', 60)->index();
            $table->string('app', 20)->nullable();
            $table->boolean('old_value');
            $table->boolean('new_value');
            $table->string('environment', 30);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor', 120); // user email or "console"
            $table->text('reason');
            $table->string('approval_reference', 200)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feature_flag_audits');
        Schema::dropIfExists('feature_flags');
    }
};
