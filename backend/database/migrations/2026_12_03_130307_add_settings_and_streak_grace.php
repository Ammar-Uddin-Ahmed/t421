<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_profiles', function (Blueprint $table) {
            $table->boolean('quiet_mode')->default(false);             // no confetti, praise or streak reminders
            $table->boolean('grace_days_enabled')->default(true);
            $table->string('teacher_gender_preference', 10)->default('any');   // any | women | men (private to the learner)
        });

        Schema::create('streak_grace_uses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('used_on');                                    // the missed day the grace day covered
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['user_id', 'used_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('streak_grace_uses');

        Schema::table('student_profiles', function (Blueprint $table) {
            $table->dropColumn(['quiet_mode', 'grace_days_enabled', 'teacher_gender_preference']);
        });
    }
};
