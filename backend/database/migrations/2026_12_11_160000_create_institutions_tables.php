<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F-072 institutions (schools, universities, employers) with their country and curriculum board, the staff who see
 * the institution portal, and the cohorts they run with us. F-075 maps courses to curriculum standard codes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('institutions', function (Blueprint $table) {
            $table->id();
            $table->string('name_en');
            $table->string('name_ar');
            $table->char('country', 2);                         // ISO 3166-1 alpha-2
            $table->string('curriculum_board', 30)->nullable(); // key of config('lisan.curriculum_boards')
            $table->string('sourced_id', 64)->unique();         // stable id used in OneRoster exports
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('institution_user', function (Blueprint $table) {
            $table->foreignId('institution_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 20)->default('admin');       // admin (sees the portal)
            $table->timestamps();
            $table->primary(['institution_id', 'user_id']);
        });

        Schema::table('cohorts', function (Blueprint $table) {
            $table->foreignId('institution_id')->nullable()->after('tutor_id')->constrained()->nullOnDelete();
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->jsonb('curriculum_codes')->nullable();      // [{board, code, label}]
        });
    }

    public function down(): void
    {
        Schema::table('courses', fn (Blueprint $table) => $table->dropColumn('curriculum_codes'));
        Schema::table('cohorts', fn (Blueprint $table) => $table->dropConstrainedForeignId('institution_id'));
        Schema::dropIfExists('institution_user');
        Schema::dropIfExists('institutions');
    }
};
