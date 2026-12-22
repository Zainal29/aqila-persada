<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('affiliates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('referral_code', 32)->unique();
            $table->string('bank_name', 60);
            $table->string('bank_account_number', 50);
            $table->string('bank_account_name');
            $table->string('status', 20)->default('pending'); // pending | approved | rejected | blocked
            $table->text('rejection_reason')->nullable();
            $table->boolean('duplicate_account_flag')->default(false);
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index('bank_account_number');
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_code', 40)->unique();
            $table->foreignId('student_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('package_id')->constrained()->restrictOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('branch_class_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('mentor_id')->nullable()->constrained('mentor_profiles')->nullOnDelete();
            $table->foreignId('affiliate_id')->nullable()->constrained()->nullOnDelete();

            $table->string('class_type', 20); // reguler | privat
            $table->string('grade_level', 30);
            $table->text('student_address')->nullable();
            $table->decimal('student_lat', 10, 7)->nullable();
            $table->decimal('student_lng', 10, 7)->nullable();
            $table->decimal('distance_km', 8, 2)->nullable();
            $table->unsignedSmallInteger('billable_km')->nullable();

            $table->decimal('base_price', 12, 2);
            $table->decimal('distance_fee', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2);

            $table->unsignedSmallInteger('total_sessions');
            $table->unsignedSmallInteger('remaining_sessions');
            $table->string('status', 30)->default('awaiting_payment'); // awaiting_payment | active | completed | cancelled | expired
            $table->boolean('is_legacy_data')->default(false);
            $table->timestamps();

            $table->index(['student_id', 'status']);
            $table->index(['mentor_id', 'status']);
        });

        Schema::create('class_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('mentor_id')->nullable()->constrained('mentor_profiles')->nullOnDelete();
            $table->foreignId('branch_class_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('session_number');
            $table->dateTime('scheduled_at');
            $table->string('mentor_response', 20)->default('pending'); // pending | accepted | rejected | timeout
            $table->string('status', 20)->default('scheduled'); // scheduled | departing | arrived | ongoing | completed | rescheduled | cancelled
            $table->boolean('student_present')->nullable();
            $table->string('no_show_photo_path')->nullable();
            $table->boolean('early_finish_approved_by_parent')->default(false);
            $table->dateTime('departed_at')->nullable();
            $table->dateTime('arrived_at')->nullable();
            $table->decimal('arrived_lat', 10, 7)->nullable();
            $table->decimal('arrived_lng', 10, 7)->nullable();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('ended_at')->nullable();
            $table->unsignedSmallInteger('actual_minutes')->nullable();
            $table->boolean('duration_flagged')->default(false);
            $table->text('attendance_note')->nullable();
            $table->timestamps();

            $table->unique(['order_id', 'session_number']);
            $table->index(['mentor_id', 'scheduled_at']);
            $table->index(['status', 'duration_flagged']);
        });

        Schema::create('session_trackings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('mentor_id')->constrained('mentor_profiles')->cascadeOnDelete();
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->boolean('is_out_of_radius')->default(false);
            $table->dateTime('recorded_at');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['class_session_id', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('session_trackings');
        Schema::dropIfExists('class_sessions');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('affiliates');
    }
};
