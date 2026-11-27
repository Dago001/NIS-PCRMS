<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('countries', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->char('iso2', 2)->unique();
            $table->char('iso3', 3)->unique();
            $table->string('name', 120)->unique();
            $table->string('nationality', 120)->nullable();
            $table->string('region', 80)->nullable()->index();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('passport_types', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 100)->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('recovery_categories', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 100)->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('formations', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 160);
            $table->string('formation_type', 60)->index();
            $table->string('state', 80)->nullable()->index();
            $table->string('address', 255)->nullable();
            $table->string('commander_name', 120)->nullable();
            $table->string('contact_email', 150)->nullable();
            $table->string('contact_phone', 40)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('diplomatic_missions', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 180);
            $table->string('mission_type', 60)->index(); // Embassy, High Commission, Consulate General, Permanent Mission
            $table->foreignId('country_id')->constrained('countries')->restrictOnDelete();
            $table->string('city', 100);
            $table->string('address', 255)->nullable();
            $table->string('contact_email', 150)->nullable();
            $table->string('contact_phone', 50)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('foreign_agencies', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 180);
            $table->string('agency_type', 80)->index();
            $table->foreignId('country_id')->constrained('countries')->restrictOnDelete();
            $table->string('city', 100)->nullable();
            $table->string('contact_person', 120)->nullable();
            $table->text('contact_email_encrypted')->nullable();
            $table->text('contact_phone_encrypted')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->index(['country_id', 'agency_type']);
        });

        Schema::create('system_settings', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('key', 100)->unique();
            $table->string('group', 50)->index();
            $table->string('label', 150);
            $table->text('value')->nullable();
            $table->string('type', 30)->default('string'); // string, integer, boolean, json
            $table->text('description')->nullable();
            $table->boolean('is_public')->default(false);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_settings');
        Schema::dropIfExists('foreign_agencies');
        Schema::dropIfExists('diplomatic_missions');
        Schema::dropIfExists('formations');
        Schema::dropIfExists('recovery_categories');
        Schema::dropIfExists('passport_types');
        Schema::dropIfExists('countries');
    }
};
