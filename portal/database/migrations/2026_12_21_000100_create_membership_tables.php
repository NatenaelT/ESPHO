<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('member_no', 30)->nullable()->unique();
            $table->string('title', 30)->nullable();
            $table->string('first_name');
            $table->string('middle_name')->nullable();
            $table->string('last_name');
            $table->string('phone', 30)->nullable();
            $table->string('region', 80)->nullable()->index();
            $table->string('city', 80)->nullable();
            $table->string('institution')->nullable()->index();
            $table->string('profession', 120)->nullable();
            $table->string('specialty', 120)->nullable();
            $table->string('license_number', 80)->nullable();
            $table->boolean('directory_opt_in')->default(false);
            $table->boolean('communications_opt_in')->default(true);
            $table->timestamp('consent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('membership_categories', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 50)->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->text('eligibility')->nullable();
            $table->text('benefits')->nullable();
            $table->boolean('requires_documents')->default(true);
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('fee_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('membership_category_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('amount_minor'); // ETB cents, nonnegative
            $table->char('currency', 3)->default('ETB');
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->string('billing_period', 20)->default('rolling'); // rolling | calendar
            $table->unsignedSmallInteger('period_months')->default(12);
            $table->unsignedSmallInteger('grace_days')->default(30);
            $table->string('late_renewal_policy', 30)->default('from_payment'); // from_payment | from_prior_expiry
            $table->string('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['membership_category_id', 'effective_from']);
        });

        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('membership_category_id')->constrained();
            $table->string('type', 20)->default('new'); // new | renewal | category_change
            $table->string('state', 30)->default('draft')->index();
            $table->json('profile_snapshot')->nullable();
            $table->text('statement')->nullable();
            $table->timestamp('submitted_on')->nullable()->index();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->string('decision_reason', 1000)->nullable();
            $table->timestamps();
        });

        Schema::create('application_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->string('document_type', 50);
            $table->string('original_name');
            $table->string('file_key'); // path on private disk
            $table->string('mime', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->string('sha256', 64);
            $table->string('scan_state', 20)->default('pending'); // pending | clean | infected | skipped
            $table->timestamps();
        });

        Schema::create('memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('membership_category_id')->constrained();
            $table->string('status', 20)->default('pending')->index(); // pending, active, expired, suspended, resigned
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable()->index();
            $table->string('activation_reason')->nullable();
            $table->string('verification_token', 64)->nullable()->unique();
            $table->timestamp('last_reminder_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('memberships');
        Schema::dropIfExists('application_documents');
        Schema::dropIfExists('applications');
        Schema::dropIfExists('fee_versions');
        Schema::dropIfExists('membership_categories');
        Schema::dropIfExists('member_profiles');
    }
};
