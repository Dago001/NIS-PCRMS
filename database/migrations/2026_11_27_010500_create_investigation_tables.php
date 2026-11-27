<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('investigation_cases', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('case_reference', 40)->unique();
            $table->string('title', 200);
            $table->foreignId('lead_investigator_id')->constrained('users')->restrictOnDelete();
            $table->string('department', 120)->default('Investigation & Compliance');
            $table->string('unit', 120)->default('Document Fraud Unit');
            $table->date('investigation_date')->index();
            $table->string('nature_of_investigation', 120)->index();
            $table->string('status', 30)->default('open')->index(); // open, active, suspended, concluded, closed
            $table->longText('summary')->nullable();
            $table->longText('outcome')->nullable();
            $table->date('closure_date')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('investigation_passports', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('investigation_case_id')->constrained('investigation_cases')->restrictOnDelete();
            $table->foreignId('passport_id')->constrained('passports')->restrictOnDelete();
            $table->string('role_in_case', 80)->default('Primary Exhibit');
            $table->string('hold_type', 30)->default('none')->index(); // none, investigative_hold, legal_hold
            $table->boolean('hold_active')->default(false)->index();
            $table->foreignId('hold_imposed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('hold_imposed_at')->nullable();
            $table->text('hold_reason')->nullable();
            $table->foreignId('hold_lifted_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('hold_lift_approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('hold_lifted_at')->nullable();
            $table->text('hold_lift_reason')->nullable();
            $table->foreignId('linked_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('linked_at')->useCurrent();
            $table->timestamps();

            $table->unique(['investigation_case_id', 'passport_id']);
        });

        Schema::create('investigation_documents', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('investigation_case_id')->constrained('investigation_cases')->restrictOnDelete();
            $table->foreignId('passport_id')->nullable()->constrained('passports')->restrictOnDelete();
            $table->string('document_type', 60)->default('investigation_report');
            $table->string('title', 180);
            $table->string('original_filename', 255);
            $table->string('stored_filename', 120)->unique();
            $table->string('storage_disk', 40)->default('private_documents');
            $table->string('storage_path', 255);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size');
            $table->char('sha256_hash', 64);
            $table->boolean('is_encrypted')->default(true);
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('uploaded_at')->useCurrent();
            $table->timestamps();
        });

        Schema::create('investigation_notes', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('investigation_case_id')->constrained('investigation_cases')->restrictOnDelete();
            $table->foreignId('passport_id')->nullable()->constrained('passports')->restrictOnDelete();
            $table->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $table->string('note_type', 40)->default('progress'); // progress, finding, hold_justification, clearance, general
            $table->longText('content');
            $table->boolean('is_confidential')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('investigation_notes');
        Schema::dropIfExists('investigation_documents');
        Schema::dropIfExists('investigation_passports');
        Schema::dropIfExists('investigation_cases');
    }
};
