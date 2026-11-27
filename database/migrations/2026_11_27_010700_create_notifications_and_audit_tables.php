<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        /*
        |----------------------------------------------------------------------
        | Append-Only Hash-Chained Audit Ledger
        |----------------------------------------------------------------------
        | Protected at both application layer and MySQL trigger level against
        | unauthorized UPDATE or DELETE operations. Each entry cryptographically
        | chains to the previous sequence entry's SHA-256 hash.
        */
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->unsignedBigInteger('sequence_number')->unique();
            $table->string('category', 40)->index(); // auth, passport, storage, custody, investigation, release, document, report, user, system
            $table->string('action', 80)->index();
            $table->string('auditable_type', 160)->nullable()->index();
            $table->unsignedBigInteger('auditable_id')->nullable()->index();
            $table->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('actor_name', 150)->nullable();
            $table->string('actor_service_number', 50)->nullable()->index();
            $table->string('actor_role', 80)->nullable();
            $table->string('ip_address', 45)->nullable()->index();
            $table->string('user_agent', 512)->nullable();
            $table->string('request_method', 12)->nullable();
            $table->string('request_url', 500)->nullable();
            $table->text('description');
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->json('metadata')->nullable();
            $table->char('previous_hash', 64);
            $table->char('record_hash', 64)->unique();
            $table->timestamp('occurred_at')->useCurrent()->index();

            $table->index(['auditable_type', 'auditable_id']);
            $table->index(['category', 'occurred_at']);
        });

        // Database-level append-only protection triggers on MySQL (when DB privileges allow triggers)
        if (DB::getDriverName() === 'mysql') {
            try {
                DB::unprepared("
                    CREATE TRIGGER audit_logs_prevent_update
                    BEFORE UPDATE ON audit_logs
                    FOR EACH ROW
                    BEGIN
                        SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'Audit log records are immutable and cannot be modified.';
                    END
                ");

                DB::unprepared("
                    CREATE TRIGGER audit_logs_prevent_delete
                    BEFORE DELETE ON audit_logs
                    FOR EACH ROW
                    BEGIN
                        SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'Audit log records are append-only and cannot be deleted.';
                    END
                ");
            } catch (\Throwable $e) {
                // Restricted DB users without SUPER/log_bin_trust_function_creators enforce append-only via GRANT SELECT, INSERT
            }
        } elseif (DB::getDriverName() === 'sqlite') {
            DB::unprepared("
                CREATE TRIGGER audit_logs_prevent_update
                BEFORE UPDATE ON audit_logs
                BEGIN
                    SELECT RAISE(ABORT, 'Audit log records are immutable and cannot be modified.');
                END
            ");

            DB::unprepared("
                CREATE TRIGGER audit_logs_prevent_delete
                BEFORE DELETE ON audit_logs
                BEGIN
                    SELECT RAISE(ABORT, 'Audit log records are append-only and cannot be deleted.');
                END
            ");
        }

        Schema::create('document_access_logs', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('document_type', 80); // passport_document, investigation_document, release_receipt
            $table->unsignedBigInteger('document_id')->index();
            $table->foreignId('passport_id')->nullable()->constrained('passports')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('action', 30)->index(); // view, download, preview
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 512)->nullable();
            $table->timestamp('accessed_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'sqlite'], true)) {
            DB::unprepared('DROP TRIGGER IF EXISTS audit_logs_prevent_update');
            DB::unprepared('DROP TRIGGER IF EXISTS audit_logs_prevent_delete');
        }
        Schema::dropIfExists('document_access_logs');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('notifications');
    }
};
