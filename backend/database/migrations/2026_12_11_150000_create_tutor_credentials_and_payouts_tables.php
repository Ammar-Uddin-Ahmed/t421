<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** F-062 tutor credential checks and the tutor payouts ledger (test mode: no money moves). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tutor_credentials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tutor_id')->constrained('users')->cascadeOnDelete();
            $table->string('kind', 30);                         // teaching_certificate | degree | language | ijazah | other
            $table->string('title');
            $table->string('issuer');
            $table->date('issued_on')->nullable();
            $table->date('expires_on')->nullable();
            $table->string('document_path')->nullable();        // private disk
            $table->string('status', 20)->default('pending')->index();   // pending | verified | rejected
            $table->text('review_notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('tutor_payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tutor_id')->constrained('users')->restrictOnDelete();
            $table->char('period', 7);                          // YYYY-MM
            $table->decimal('gross', 12, 2);                    // course revenue excl. VAT, net of refunds
            $table->decimal('share_percent', 5, 2);
            $table->decimal('amount', 12, 2);
            $table->char('currency', 3)->default('SAR');
            $table->unsignedInteger('orders_count')->default(0);
            $table->string('status', 20)->default('pending')->index();   // pending | approved | paid
            $table->string('mode', 10)->default('test');        // test only until a payout provider is approved
            $table->string('reference')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->unique(['tutor_id', 'period']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tutor_payouts');
        Schema::dropIfExists('tutor_credentials');
    }
};
