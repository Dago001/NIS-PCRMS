<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('release_requests', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('request_ref', 40)->unique();
            $table->foreignId('passport_id')->constrained('passports')->restrictOnDelete();

            // Claimant Information (sensitive PII encrypted at rest)
            $table->string('claimant_full_name', 180);
            $table->string('claimant_relationship', 60)->default('holder'); // holder, legal_representative, next_of_kin, diplomatic_officer, authorised_agent
            $table->string('claimant_id_type', 80); // NIN, National ID, Driver's License, International Passport, Official Diplomatic ID
            $table->text('claimant_id_number_encrypted');
            $table->string('claimant_id_number_masked', 40);
            $table->text('claimant_phone_encrypted')->nullable();
            $table->text('claimant_email_encrypted')->nullable();
            $table->text('claimant_address_encrypted')->nullable();
            $table->text('entitlement_basis');
            $table->text('request_notes')->nullable();

            $table->string('status', 35)->default('pending_verification')->index();
            // pending_verification, verified, pending_approval, approved, rejected, completed, cancelled
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();

            // Verification & Hold Clearance
            $table->boolean('identity_verified')->default(false);
            $table->boolean('entitlement_verified')->default(false);
            $table->boolean('hold_check_passed')->default(false);
            $table->timestamp('hold_check_at')->nullable();
            $table->text('hold_check_notes')->nullable();

            // Configurable Multi-Level Approval Governance
            $table->unsignedTinyInteger('approval_levels_required')->default(1);
            $table->unsignedTinyInteger('approval_levels_completed')->default(0);
            $table->timestamp('approved_at')->nullable();
            $table->text('rejection_reason')->nullable();

            // Handover & Release Completion
            $table->foreignId('released_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('released_at')->nullable();
            $table->timestamp('recipient_acknowledged_at')->nullable();
            $table->string('recipient_acknowledgement_ref', 100)->nullable();
            $table->text('handover_notes')->nullable();
            $table->timestamps();

            $table->index(['passport_id', 'status']);
        });

        Schema::create('verification_records', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('release_request_id')->constrained('release_requests')->restrictOnDelete();
            $table->foreignId('passport_id')->constrained('passports')->restrictOnDelete();
            $table->string('verification_type', 50)->index(); // claimant_identity, entitlement, hold_clearance, photo_match
            $table->foreignId('verified_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('verified_at')->useCurrent();
            $table->string('status', 30)->index(); // passed, failed, requires_escalation
            $table->string('verification_method', 120)->nullable();
            $table->text('findings')->nullable();
            $table->foreignId('supporting_document_id')->nullable()->constrained('passport_documents')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('release_approvals', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('release_request_id')->constrained('release_requests')->restrictOnDelete();
            $table->unsignedTinyInteger('approval_level')->default(1);
            $table->foreignId('approver_id')->constrained('users')->restrictOnDelete();
            $table->enum('decision', ['approved', 'rejected']);
            $table->text('remarks')->nullable();
            $table->timestamp('decided_at')->useCurrent();
            $table->timestamps();
        });

        Schema::create('release_receipts', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('receipt_number', 40)->unique();
            $table->foreignId('release_request_id')->unique()->constrained('release_requests')->restrictOnDelete();
            $table->foreignId('passport_id')->constrained('passports')->restrictOnDelete();
            $table->string('claimant_full_name', 180);
            $table->string('claimant_id_type', 80);
            $table->string('claimant_id_masked', 40);
            $table->foreignId('released_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('issued_at')->useCurrent()->index();
            $table->text('acknowledgement_statement');
            $table->string('recipient_acknowledgement_hash', 64);
            $table->string('verification_code', 64)->unique();
            $table->string('pdf_path', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('release_receipts');
        Schema::dropIfExists('release_approvals');
        Schema::dropIfExists('verification_records');
        Schema::dropIfExists('release_requests');
    }
};
