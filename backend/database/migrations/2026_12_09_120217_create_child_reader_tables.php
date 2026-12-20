<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per child: where they stopped reading.
        Schema::create('child_reading_positions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_profile_id')->unique()->constrained('child_profiles')->cascadeOnDelete();
            $table->unsignedSmallInteger('surah');
            $table->unsignedSmallInteger('ayah');
            $table->timestamps();
        });

        // Append-only log of what the child did; read by the parent portal.
        Schema::create('child_progress_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_profile_id')->constrained('child_profiles')->cascadeOnDelete();
            $table->string('type', 30);
            $table->unsignedSmallInteger('surah')->nullable();
            $table->unsignedSmallInteger('ayah_from')->nullable();
            $table->unsignedSmallInteger('ayah_to')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->index(['child_profile_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('child_progress_events');
        Schema::dropIfExists('child_reading_positions');
    }
};
