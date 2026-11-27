<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('storage_rooms', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 120);
            $table->string('building', 120)->nullable();
            $table->string('floor', 40)->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('capacity')->default(1000);
            $table->foreignId('custodian_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('storage_cabinets', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('storage_room_id')->constrained('storage_rooms')->restrictOnDelete();
            $table->string('code', 30);
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->unsignedInteger('capacity')->default(250);
            $table->foreignId('custodian_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->unique(['storage_room_id', 'code']);
        });

        Schema::create('storage_shelves', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('storage_cabinet_id')->constrained('storage_cabinets')->restrictOnDelete();
            $table->string('code', 30);
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->unsignedInteger('capacity')->default(50);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->unique(['storage_cabinet_id', 'code']);
        });

        Schema::create('storage_boxes', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('storage_shelf_id')->constrained('storage_shelves')->restrictOnDelete();
            $table->string('code', 30);
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->unsignedInteger('capacity')->default(25);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->unique(['storage_shelf_id', 'code']);
        });

        Schema::create('storage_envelopes', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('storage_box_id')->constrained('storage_boxes')->restrictOnDelete();
            $table->string('code', 40);
            $table->string('label', 120);
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('capacity')->default(1);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->unique(['storage_box_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('storage_envelopes');
        Schema::dropIfExists('storage_boxes');
        Schema::dropIfExists('storage_shelves');
        Schema::dropIfExists('storage_cabinets');
        Schema::dropIfExists('storage_rooms');
    }
};
