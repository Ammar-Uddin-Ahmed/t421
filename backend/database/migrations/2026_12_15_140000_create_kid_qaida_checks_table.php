<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Qaida recognition checks in kids mode (F-013): per child and Qaida item, how often the child picked the right card
 * and how often a wrong one. Counts only, for the parent's progress view ("letters to practise").
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kid_qaida_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('item_key', 40);
            $table->unsignedInteger('correct')->default(0);
            $table->unsignedInteger('wrong')->default(0);
            $table->timestamps();
            $table->unique(['user_id', 'item_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kid_qaida_checks');
    }
};
