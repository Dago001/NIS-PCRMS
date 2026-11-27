<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('passport_holders', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('surname', 120)->index();
            $table->string('other_names', 160)->index();
            $table->date('date_of_birth')->nullable()->index();
            $table->enum('sex', ['M', 'F', 'X'])->default('M');
            $table->foreignId('nationality_country_id')->constrained('countries')->restrictOnDelete();
            $table->string('place_of_birth', 150)->nullable();
            $table->text('phone_encrypted')->nullable();
            $table->text('email_encrypted')->nullable();
            $table->text('address_encrypted')->nullable();
            $table->text('national_id_encrypted')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['surname', 'other_names']);
        });

        Schema::create('passports', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('tracking_number', 40)->unique(); // e.g. DFU-2026-000001
            $table->string('qr_token', 64)->unique(); // Opaque random token - zero PII
            $table->foreignId('passport_holder_id')->constrained('passport_holders')->restrictOnDelete();
            $table->text('passport_number_encrypted');
            $table->char('passport_number_hash', 64)->index(); // HMAC-SHA256 for exact search & duplicate check
            $table->string('passport_number_masked', 32)->index();
            // Enforces unique (issuing_country, passport_type, passport_number_hash) unless supervisor approves duplicate exception
            $table->string('unique_document_guard', 120)->nullable()->unique();
            $table->foreignId('passport_type_id')->constrained('passport_types')->restrictOnDelete();
            $table->foreignId('issuing_country_id')->constrained('countries')->restrictOnDelete();
            $table->date('date_of_issue')->nullable();
            $table->date('expiry_date')->nullable()->index();
            $table->string('place_of_issue', 150)->nullable();
            $table->string('issuing_authority', 180)->nullable();

            $table->string('operational_status', 40)->default('received')->index();
            $table->boolean('is_draft')->default(false)->index();
            $table->boolean('has_legal_hold')->default(false)->index();
            $table->boolean('has_investigative_hold')->default(false)->index();

            $table->foreignId('current_custodian_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->unsignedBigInteger('current_storage_location_id')->nullable()->index();
            $table->foreignId('current_envelope_id')->nullable()->constrained('storage_envelopes')->restrictOnDelete();

            // NIS Receipt & Handover Details
            $table->date('date_received')->nullable()->index();
            $table->foreignId('receiving_officer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('receiving_formation_id')->nullable()->constrained('formations')->restrictOnDelete();
            $table->string('source_of_receipt', 150)->nullable();
            $table->foreignId('transmitting_formation_id')->nullable()->constrained('formations')->restrictOnDelete();
            $table->string('handing_over_officer_name', 140)->nullable();
            $table->string('handing_over_officer_rank', 80)->nullable();
            $table->string('handing_over_officer_service_no', 50)->nullable();
            $table->string('handover_reference', 120)->nullable()->index();
            $table->string('passport_condition', 50)->default('Intact');
            $table->text('accompanying_documents_summary')->nullable();

            // Duplicate Exception Governance
            $table->boolean('duplicate_exception_approved')->default(false);
            $table->text('duplicate_exception_reason')->nullable();
            $table->foreignId('duplicate_exception_approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('duplicate_of_passport_id')->nullable()->constrained('passports')->restrictOnDelete();

            $table->foreignId('registered_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('registered_at')->nullable()->index();
            $table->timestamp('released_at')->nullable()->index();
            $table->timestamps();

            $table->index(['issuing_country_id', 'passport_type_id', 'passport_number_hash'], 'passports_dedup_lookup_idx');
            $table->index(['operational_status', 'created_at']);
        });

        Schema::create('recovery_records', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('passport_id')->unique()->constrained('passports')->restrictOnDelete();
            $table->foreignId('recovery_category_id')->constrained('recovery_categories')->restrictOnDelete();
            $table->foreignId('recovery_country_id')->constrained('countries')->restrictOnDelete();
            $table->string('state_province', 120)->nullable();
            $table->string('city', 120)->nullable();
            $table->string('specific_location', 255)->nullable();
            $table->date('date_of_recovery')->nullable()->index();
            $table->text('circumstances')->nullable();
            $table->text('reason_for_seizure')->nullable();
            $table->string('recovering_authority', 180)->nullable();
            $table->string('reporting_agency', 180)->nullable();
            $table->string('case_reference', 120)->nullable()->index();
            $table->string('police_report_number', 120)->nullable()->index();
            $table->string('foreign_immigration_reference', 120)->nullable()->index();

            // Foreign Agency & Diplomatic Mission Details
            $table->foreignId('foreign_agency_id')->nullable()->constrained('foreign_agencies')->restrictOnDelete();
            $table->foreignId('diplomatic_mission_id')->nullable()->constrained('diplomatic_missions')->restrictOnDelete();
            $table->string('correspondence_reference', 120)->nullable()->index();
            $table->date('correspondence_date')->nullable();
            $table->date('transmission_date')->nullable();
            $table->string('transmission_method', 80)->nullable();
            $table->longText('narrative')->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('passport_documents', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('passport_id')->constrained('passports')->restrictOnDelete();
            $table->string('document_type', 50)->index();
            $table->string('title', 180);
            $table->string('original_filename', 255);
            $table->string('stored_filename', 120)->unique();
            $table->string('storage_disk', 40)->default('private_documents');
            $table->string('storage_path', 255);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size');
            $table->char('sha256_hash', 64)->index();
            $table->boolean('is_encrypted')->default(true);
            $table->string('scan_status', 30)->default('clean');
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('uploaded_at')->useCurrent();
            $table->timestamps();
        });

        Schema::create('storage_locations', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('passport_id')->constrained('passports')->restrictOnDelete();
            $table->foreignId('storage_room_id')->constrained('storage_rooms')->restrictOnDelete();
            $table->foreignId('storage_cabinet_id')->constrained('storage_cabinets')->restrictOnDelete();
            $table->foreignId('storage_shelf_id')->constrained('storage_shelves')->restrictOnDelete();
            $table->foreignId('storage_box_id')->constrained('storage_boxes')->restrictOnDelete();
            $table->foreignId('storage_envelope_id')->constrained('storage_envelopes')->restrictOnDelete();
            $table->string('location_code', 160)->index();
            $table->boolean('is_active')->default(true)->index();
            // Unique nullable guards prevent multiple active locations per passport & double-booking single-capacity envelopes
            $table->unsignedBigInteger('active_passport_id')->nullable()->unique();
            $table->unsignedBigInteger('active_envelope_id')->nullable()->unique();
            $table->text('assignment_notes')->nullable();
            $table->foreignId('assigned_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('assigned_at')->useCurrent()->index();
            $table->foreignId('vacated_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('vacated_at')->nullable();
            $table->string('vacated_reason', 255)->nullable();
            $table->timestamps();
        });

        Schema::table('passports', function (Blueprint $table) {
            $table->foreign('current_storage_location_id')
                ->references('id')
                ->on('storage_locations')
                ->restrictOnDelete();
        });

        Schema::create('storage_reconciliations', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('reconciliation_ref', 40)->unique();
            $table->foreignId('storage_room_id')->constrained('storage_rooms')->restrictOnDelete();
            $table->foreignId('storage_cabinet_id')->nullable()->constrained('storage_cabinets')->restrictOnDelete();
            $table->unsignedInteger('expected_count')->default(0);
            $table->unsignedInteger('verified_count')->default(0);
            $table->unsignedInteger('discrepancy_count')->default(0);
            $table->string('status', 30)->default('completed')->index(); // in_progress, completed, discrepancy_flagged
            $table->text('discrepancy_details')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('conducted_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('conducted_at')->useCurrent()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('storage_reconciliations');
        Schema::table('passports', function (Blueprint $table) {
            $table->dropForeign(['current_storage_location_id']);
        });
        Schema::dropIfExists('storage_locations');
        Schema::dropIfExists('passport_documents');
        Schema::dropIfExists('recovery_records');
        Schema::dropIfExists('passports');
        Schema::dropIfExists('passport_holders');
    }
};
