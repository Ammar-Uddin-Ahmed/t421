<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * F-098: pricing structure without prices. Scholarships an adult learner can apply for (an administrator awards a
 * percentage off one course), the discount recorded on the order, and the plan tiers (individual, family, school) with
 * no price and switched off until the owner sets them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scholarships', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->string('status', 16)->default('pending')->index();
            // Optional, in the learner's own words; kept short (minimum data).
            $table->string('reason', 600)->nullable();
            $table->unsignedTinyInteger('percent')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->string('decision_note', 1000)->nullable();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index(['user_id', 'course_id']);
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->decimal('list_price', 10, 2)->nullable()->after('cohort_id');
            $table->decimal('discount_amount', 10, 2)->default(0)->after('list_price');
            $table->foreignId('scholarship_id')->nullable()->after('discount_amount')->constrained()->nullOnDelete();
        });

        Schema::create('pricing_plans', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name_en');
            $table->string('name_ar');
            $table->unsignedSmallInteger('seats')->default(1);
            $table->string('billing_period', 16)->default('year');
            // No price until the owner sets one; a plan without a price cannot be switched on.
            $table->decimal('price', 10, 2)->nullable();
            $table->boolean('is_active')->default(false);
            $table->string('notes', 1000)->nullable();
            $table->timestamps();
        });

        $now = now();
        DB::table('pricing_plans')->insert([
            ['code' => 'individual', 'name_en' => 'Individual', 'name_ar' => 'فردي', 'seats' => 1, 'billing_period' => 'year', 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'family', 'name_en' => 'Family', 'name_ar' => 'عائلي', 'seats' => 5, 'billing_period' => 'year', 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'school', 'name_en' => 'School', 'name_ar' => 'مدرسة', 'seats' => 30, 'billing_period' => 'year', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('pricing_plans');
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('scholarship_id');
            $table->dropColumn(['list_price', 'discount_amount']);
        });
        Schema::dropIfExists('scholarships');
    }
};
