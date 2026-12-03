<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_profiles', function (Blueprint $table) {
            $table->unsignedTinyInteger('daily_goal')->default(3);   // phrases per day, 1 to 20
        });

        // One row per phrase a learner finished on a day (their local date), so the goal ring and the history are exact.
        Schema::create('phrase_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lesson_phrase_id')->constrained()->cascadeOnDelete();
            $table->date('completed_on');                              // in the learner's timezone
            $table->string('mode', 10)->default('listen');             // listen | speak (speak only when voice_scoring is on)
            $table->unsignedTinyInteger('score_percent')->nullable(); // reserved for speech scoring; always null now
            $table->timestamp('completed_at')->useCurrent();
            $table->unique(['user_id', 'lesson_phrase_id', 'completed_on']);
            $table->index(['user_id', 'completed_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('phrase_progress');

        Schema::table('student_profiles', function (Blueprint $table) {
            $table->dropColumn('daily_goal');
        });
    }
};
