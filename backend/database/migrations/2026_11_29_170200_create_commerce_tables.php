<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Commerce & finance: orders, payments (Alinma Pay / sandbox), idempotent webhook log,
 * ZATCA-style tax invoices + credit notes, refunds, certificates.
 * Money is stored as numeric(12,2) in SAR; VAT 15% captured per order/invoice.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();               // ORD-20261129-XXXXXX
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('course_id')->constrained()->restrictOnDelete();
            $table->foreignId('cohort_id')->constrained()->restrictOnDelete();
            $table->decimal('subtotal', 12, 2);
            $table->decimal('vat_rate', 5, 2)->default(15.00);
            $table->decimal('vat_amount', 12, 2);
            $table->decimal('total', 12, 2);
            $table->decimal('refunded_amount', 12, 2)->default(0);
            $table->char('currency', 3)->default('SAR');
            $table->string('status', 20)->default('pending')->index(); // pending|paid|failed|cancelled|refunded|partially_refunded
            $table->timestamp('paid_at')->nullable();
            $table->jsonb('meta')->nullable();
            $table->timestamps();
        });

        Schema::table('enrollments', function (Blueprint $table) {
            $table->foreign('order_id')->references('id')->on('orders')->nullOnDelete();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->string('gateway', 20);                        // alinma | sandbox
            $table->string('gateway_reference')->nullable();      // Alinma transaction / payment id
            $table->string('method', 20)->nullable();             // mada | visa | mastercard | applepay
            $table->decimal('amount', 12, 2);
            $table->char('currency', 3)->default('SAR');
            $table->string('status', 20)->default('initiated')->index(); // initiated|pending|captured|failed|cancelled|refunded
            $table->text('checkout_url')->nullable();
            $table->string('card_brand', 20)->nullable();
            $table->string('card_last4', 4)->nullable();
            $table->string('failure_reason')->nullable();
            $table->jsonb('raw_response')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('reconciled_at')->nullable();       // matched against Alinma settlement report
            $table->timestamps();
            $table->unique(['gateway', 'gateway_reference']);
        });

        Schema::create('payment_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('gateway', 20);
            $table->string('event_id');                           // gateway event / notification id
            $table->string('event_type')->nullable();
            $table->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('signature_valid')->default(false);
            $table->jsonb('payload');
            $table->timestamp('processed_at')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();
            $table->unique(['gateway', 'event_id']);              // idempotency
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();               // INV-2026-000001 / CN-2026-000001
            $table->string('type', 20)->default('invoice');       // invoice | credit_note
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('related_invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->uuid('uuid')->unique();                       // ZATCA invoice UUID
            $table->timestamp('issued_at');
            // seller snapshot
            $table->string('seller_name');
            $table->string('seller_name_ar')->nullable();
            $table->string('seller_vat_number', 20);
            $table->string('seller_cr_number', 20)->nullable();
            $table->text('seller_address')->nullable();
            // buyer snapshot
            $table->string('buyer_name');
            $table->string('buyer_email')->nullable();
            $table->string('buyer_vat_number', 20)->nullable();
            // totals
            $table->decimal('subtotal', 12, 2);
            $table->decimal('vat_amount', 12, 2);
            $table->decimal('total', 12, 2);
            $table->char('currency', 3)->default('SAR');
            $table->text('zatca_qr');                             // base64 TLV (Phase 1)
            $table->string('pdf_path')->nullable();
            $table->timestamps();
        });

        Schema::create('invoice_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->string('description_en');
            $table->string('description_ar')->nullable();
            $table->decimal('quantity', 10, 2)->default(1);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('vat_rate', 5, 2)->default(15.00);
            $table->decimal('vat_amount', 12, 2);
            $table->decimal('line_total', 12, 2);                 // incl. VAT
            $table->timestamps();
        });

        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('payment_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('reason')->nullable();
            $table->string('status', 20)->default('requested');   // requested|processing|completed|failed
            $table->string('gateway_reference')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('credit_note_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('number', 30)->unique();
            $table->timestamp('issued_at');
            $table->string('pdf_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificates');
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('invoice_lines');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('payment_webhook_events');
        Schema::dropIfExists('payments');
        Schema::table('enrollments', fn (Blueprint $t) => $t->dropForeign(['order_id']));
        Schema::dropIfExists('orders');
    }
};
