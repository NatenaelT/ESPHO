<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('membership_category_id')->nullable()->constrained();
            $table->foreignId('fee_version_id')->nullable()->constrained();
            $table->foreignId('application_id')->nullable()->constrained()->nullOnDelete();
            $table->string('purpose', 20)->default('new'); // new | renewal | other
            $table->unsignedBigInteger('total_minor');
            $table->char('currency', 3)->default('ETB');
            $table->date('issued_on');
            $table->date('due_on')->nullable()->index();
            $table->string('status', 20)->default('open')->index(); // open, paid, waived, void, refunded
            $table->json('fee_snapshot')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('fulfilled_at')->nullable();
            $table->timestamps();
        });

        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->string('description');
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedBigInteger('unit_minor');
            $table->unsignedBigInteger('amount_minor');
            $table->timestamps();
        });

        Schema::create('membership_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('membership_id')->constrained()->cascadeOnDelete();
            $table->foreignId('membership_category_id')->constrained();
            $table->foreignId('application_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('invoice_id')->nullable()->unique()->constrained();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('source', 20); // application | renewal | import | waiver
            $table->timestamps();
        });

        Schema::create('payment_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained();
            $table->string('gateway', 20); // chapa_v2 | fake | manual
            $table->string('reference', 20)->unique(); // merchant reference, max 20 chars
            $table->uuid('idempotency_key')->unique();
            $table->string('gateway_reference', 100)->nullable()->index();
            $table->string('checkout_url', 1000)->nullable();
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency', 3)->default('ETB');
            $table->string('state', 20)->default('created')->index(); // created, pending, verified, failed, canceled, expired, mismatch
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->unsignedSmallInteger('verify_attempts')->default(0);
            $table->timestamp('next_verify_at')->nullable()->index();
            $table->string('failure_reason')->nullable();
            $table->json('gateway_payload')->nullable(); // redacted verification response
            $table->timestamps();
        });

        Schema::create('payment_events', function (Blueprint $table) {
            $table->id();
            $table->string('gateway', 20);
            $table->string('event_identifier', 150)->nullable();
            $table->char('digest', 64)->unique(); // sha256 of raw body - deduplication
            $table->string('payment_reference', 100)->nullable()->index();
            $table->foreignId('payment_attempt_id')->nullable()->constrained()->nullOnDelete();
            $table->string('processing_state', 20)->default('received'); // received, processed, ignored, failed
            $table->json('payload');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('receipts', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->foreignId('invoice_id')->unique()->constrained(); // exactly one receipt per invoice
            $table->foreignId('payment_attempt_id')->nullable()->unique()->constrained();
            $table->foreignId('user_id')->constrained();
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency', 3)->default('ETB');
            $table->string('method', 30);
            $table->timestamp('issued_at');
            $table->timestamps();
        });

        Schema::create('manual_payment_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained();
            $table->string('kind', 20)->default('bank_transfer'); // bank_transfer | waiver
            $table->string('bank_reference', 100)->nullable();
            $table->unsignedBigInteger('amount_minor');
            $table->date('paid_on')->nullable();
            $table->string('proof_file_key')->nullable();
            $table->string('proof_mime', 100)->nullable();
            $table->text('explanation')->nullable();
            $table->foreignId('submitted_by')->constrained('users');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('review_note', 1000)->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->string('decision_note', 1000)->nullable();
            $table->string('status', 20)->default('submitted')->index(); // submitted, reviewed, approved, rejected
            $table->timestamps();
        });

        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('receipt_id')->constrained();
            $table->unsignedBigInteger('amount_minor');
            $table->string('reason', 1000);
            $table->string('status', 20)->default('requested')->index(); // requested, approved, rejected, processed
            $table->foreignId('requested_by')->constrained('users');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->string('decision_note', 1000)->nullable();
            $table->string('external_reference', 100)->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('settlements', function (Blueprint $table) {
            $table->id();
            $table->string('batch_reference', 100)->unique();
            $table->string('gateway', 20)->default('chapa_v2');
            $table->date('settled_on');
            $table->unsignedBigInteger('gross_minor');
            $table->unsignedBigInteger('fee_minor')->default(0);
            $table->unsignedBigInteger('net_minor');
            $table->string('bank_reference', 100)->nullable();
            $table->string('status', 20)->default('unmatched'); // unmatched, matched, discrepancy
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('settlement_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('settlement_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_attempt_id')->unique()->constrained();
            $table->unsignedBigInteger('amount_minor');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['settlement_items', 'settlements', 'refunds', 'manual_payment_requests', 'receipts', 'payment_events', 'payment_attempts', 'membership_periods', 'invoice_items', 'invoices'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
