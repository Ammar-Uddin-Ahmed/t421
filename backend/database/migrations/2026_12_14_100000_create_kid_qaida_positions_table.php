<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kids mode, guided Qaida (F-013, F-117): where a child is in the Qaida (step and item, in the existing order) and how
 * many items the player has taken them through. Minimum data: a position and a count, nothing else.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kid_qaida_positions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('step')->default(0);
            $table->unsignedSmallInteger('item')->default(0);
            $table->unsignedInteger('items_seen')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kid_qaida_positions');
    }
};
