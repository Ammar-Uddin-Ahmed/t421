<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Guardian-child model. A child profile belongs to exactly one guardian (a user with role "parent") and has NO
 * login, email or password of its own: the parent opens the child's profile inside the parent's own session.
 * Data held about a child is minimised: a nickname and an age band (never a date of birth).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('child_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guardian_id')->constrained('users')->cascadeOnDelete();
            $table->string('nickname', 30);
            $table->string('age_band', 10);
            $table->string('locale', 5)->default('en');
            $table->boolean('show_on_leaderboard')->default(false); // children are never listed by default
            $table->timestamps();

            $table->index('guardian_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('child_profiles');
    }
};
