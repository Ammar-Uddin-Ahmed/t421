<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kids mode (F-117, F-010): where a child learner is in the kid reader (one ayah per screen) and how many ayat they
 * have read there. Minimum data: a position and a count, nothing else.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kid_reader_positions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('surah');
            $table->unsignedSmallInteger('ayah');
            $table->unsignedInteger('ayat_read')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kid_reader_positions');
    }
};
