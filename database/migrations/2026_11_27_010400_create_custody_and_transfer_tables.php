<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('custody_assignments', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('passport_id')->constrained('passports')->restrictOnDelete();
            $table->foreignId('custodian_id')->constrained('users')->restrictOnDelete();
            $table->string('assignment_type', 40)->index(); // storage_custodian, temporary_issue, investigation_custody, transfer_in_transit, release_processing
            $table->foreignId('assigned_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('assigned_at')->useCurrent()->index();
            $table->timestamp('expected_return_at')->nullable()->index();
            $table->timestamp('returned_at')->nullable();
            $table->boolean('is_active')->default(true)->index();
            // Database-level guard: prevents a passport from ever having > 1 active custodian concurrently
            $table->unsignedBigInteger('active_passport_id')->nullable()->unique();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('custody_transactions', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('transaction_ref', 40)->unique();
            $table->foreignId('passport_id')->constrained('passports')->restrictOnDelete();
            $table->string('transaction_type', 50)->index();
            // initial_storage, retrieval, temporary_issuance, return_to_storage,
            // officer_transfer, unit_transfer, storage_relocation,
            // formation_transfer, foreign_authority_transfer, diplomatic_mission_transfer, release_handover
            $table->foreignId('previous_custodian_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('new_custodian_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('previous_location_id')->nullable()->constrained('storage_locations')->restrictOnDelete();
            $table->foreignId('new_location_id')->nullable()->constrained('storage_locations')->restrictOnDelete();
            $table->foreignId('initiating_officer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('receiving_officer_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('approving_officer_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('external_recipient', 200)->nullable();
            $table->text('reason');
            $table->text('notes')->nullable();
            $table->timestamp('transaction_at')->useCurrent()->index();
            $table->timestamp('expected_return_at')->nullable();
            $table->timestamp('acknowledged_at')->nullable();
            $table->text('acknowledgement_notes')->nullable();
            $table->string('status', 30)->default('completed')->index(); // pending_acknowledgement, completed, cancelled, rejected
            $table->foreignId('supporting_document_id')->nullable()->constrained('passport_documents')->restrictOnDelete();
            $table->timestamps();

            $table->index(['passport_id', 'transaction_at']);
        });

        Schema::create('transfer_requests', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('request_ref', 40)->unique();
            $table->foreignId('passport_id')->constrained('passports')->restrictOnDelete();
            $table->string('transfer_type', 50)->index();
            // officer_transfer, unit_transfer, temporary_issuance, formation_transfer, foreign_authority_transfer, diplomatic_mission_transfer
            $table->foreignId('from_officer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('to_officer_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('to_formation_id')->nullable()->constrained('formations')->restrictOnDelete();
            $table->foreignId('to_foreign_agency_id')->nullable()->constrained('foreign_agencies')->restrictOnDelete();
            $table->foreignId('to_diplomatic_mission_id')->nullable()->constrained('diplomatic_missions')->restrictOnDelete();
            $table->string('to_unit_name', 140)->nullable();
            $table->string('external_recipient_name', 160)->nullable();
            $table->string('external_recipient_reference', 120)->nullable();
            $table->text('reason');
            $table->timestamp('expected_return_at')->nullable();
            $table->string('status', 35)->default('pending_acknowledgement')->index();
            // pending_approval, pending_acknowledgement, completed, rejected, cancelled
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('acknowledged_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('acknowledged_at')->nullable();
            $table->text('acknowledgement_notes')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->foreignId('custody_transaction_id')->nullable()->constrained('custody_transactions')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('transfer_approvals', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('transfer_request_id')->constrained('transfer_requests')->restrictOnDelete();
            $table->foreignId('approver_id')->constrained('users')->restrictOnDelete();
            $table->enum('decision', ['approved', 'rejected']);
            $table->text('remarks')->nullable();
            $table->timestamp('decided_at')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transfer_approvals');
        Schema::dropIfExists('transfer_requests');
        Schema::dropIfExists('custody_transactions');
        Schema::dropIfExists('custody_assignments');
    }
};
