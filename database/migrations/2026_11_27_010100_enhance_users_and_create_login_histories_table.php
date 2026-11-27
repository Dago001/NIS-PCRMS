<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('service_number', 50)->unique()->after('name');
            $table->string('rank', 80)->default('Immigration Officer')->after('service_number');
            $table->string('department', 120)->default('Investigation & Compliance')->after('rank');
            $table->string('unit', 120)->default('Document Fraud Unit')->after('department');
            $table->foreignId('formation_id')->nullable()->after('unit')->constrained('formations')->restrictOnDelete();
            $table->string('account_status', 30)->default('active')->index()->after('formation_id'); // active, inactive, suspended, locked
            $table->boolean('mfa_enabled')->default(false)->after('password');
            $table->text('mfa_secret')->nullable()->after('mfa_enabled');
            $table->text('mfa_recovery_codes')->nullable()->after('mfa_secret');
            $table->timestamp('mfa_confirmed_at')->nullable()->after('mfa_recovery_codes');
            $table->unsignedSmallInteger('failed_login_attempts')->default(0)->after('mfa_confirmed_at');
            $table->timestamp('locked_until')->nullable()->after('failed_login_attempts');
            $table->timestamp('password_changed_at')->nullable()->after('locked_until');
            $table->boolean('must_change_password')->default(false)->after('password_changed_at');
            $table->timestamp('last_login_at')->nullable()->after('must_change_password');
            $table->string('last_login_ip', 45)->nullable()->after('last_login_at');
            $table->foreignId('created_by')->nullable()->after('last_login_ip')->constrained('users')->restrictOnDelete();
        });

        Schema::create('login_histories', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('identifier_attempted', 160)->index();
            $table->string('ip_address', 45)->nullable()->index();
            $table->string('user_agent', 512)->nullable();
            $table->string('status', 30)->index(); // success, failed, locked, mfa_failed, logout
            $table->string('failure_reason', 255)->nullable();
            $table->timestamp('occurred_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('login_histories');

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['formation_id']);
            $table->dropForeign(['created_by']);
            $table->dropColumn([
                'service_number', 'rank', 'department', 'unit', 'formation_id',
                'account_status', 'mfa_enabled', 'mfa_secret', 'mfa_recovery_codes',
                'mfa_confirmed_at', 'failed_login_attempts', 'locked_until',
                'password_changed_at', 'must_change_password', 'last_login_at',
                'last_login_ip', 'created_by',
            ]);
        });
    }
};
