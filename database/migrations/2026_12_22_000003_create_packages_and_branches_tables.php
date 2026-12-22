<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('class_type', 20); // reguler | privat
            $table->string('grade_level', 30); // TK | SD | SMP
            $table->unsignedSmallInteger('session_count');
            $table->unsignedSmallInteger('duration_minutes')->default(90);
            $table->unsignedSmallInteger('quota_per_class')->nullable();
            $table->decimal('price', 12, 2);
            $table->string('image_path')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['class_type', 'grade_level', 'is_active']);
        });

        Schema::create('mentor_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('service_type', 20)->default('keduanya'); // reguler | privat | keduanya
            $table->text('bio')->nullable();
            $table->string('address')->nullable();
            $table->decimal('home_lat', 10, 7)->nullable();
            $table->decimal('home_lng', 10, 7)->nullable();
            $table->unsignedSmallInteger('service_radius_km')->default(10);
            $table->string('cv_path')->nullable();
            $table->string('certificate_path')->nullable();
            $table->string('status', 20)->default('pending'); // pending | approved | rejected
            $table->text('rejection_reason')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'service_type']);
        });

        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            // NULL dipakai cabang pusat; UNIQUE menjamin 1 mentor maksimal 1 cabang mandiri
            $table->foreignId('mentor_id')->nullable()->unique()->constrained('mentor_profiles')->nullOnDelete();
            $table->string('name');
            $table->boolean('is_central')->default(false);
            $table->string('address');
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->unsignedSmallInteger('capacity')->default(1);
            $table->text('schedule_note')->nullable();
            $table->json('photos')->nullable();
            $table->string('status', 20)->default('pending'); // pending | survey | approved | rejected | revoked
            $table->text('rejection_reason')->nullable();
            $table->timestamp('agreement_accepted_at')->nullable();
            $table->timestamp('purple_verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['is_central', 'status']);
        });

        Schema::create('branch_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('package_id')->constrained()->restrictOnDelete();
            $table->string('title');
            $table->string('day_schedule', 100);
            $table->unsignedSmallInteger('seat_capacity');
            $table->unsignedSmallInteger('seats_taken')->default(0);
            $table->string('status', 20)->default('pending'); // pending | approved | rejected | closed
            $table->text('rejection_reason')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index(['branch_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branch_classes');
        Schema::dropIfExists('branches');
        Schema::dropIfExists('mentor_profiles');
        Schema::dropIfExists('packages');
    }
};
