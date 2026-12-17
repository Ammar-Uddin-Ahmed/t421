<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A scholar's mark on one item of a submitted Qaida recording set: pass, minor or fail, with the problems heard. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qaida_item_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('qaida_recording_submission_id')->constrained()->cascadeOnDelete();
            $table->string('item_key', 40);
            $table->foreignId('scholar_id')->constrained('users')->cascadeOnDelete();
            $table->string('verdict', 10); // pass | minor | fail
            $table->json('problems')->nullable(); // makhraj, sifaat, vowel, sukoon, shaddah, madd, unclear
            $table->text('note')->nullable();
            $table->timestamps();
            $table->unique(['qaida_recording_submission_id', 'item_key', 'scholar_id'], 'qaida_item_reviews_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qaida_item_reviews');
    }
};
