<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->nullable()->constrained()->nullOnDelete();
            $table->string('grade_level', 30);
            $table->string('title');
            $table->string('file_path')->nullable();
            $table->longText('content')->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        Schema::create('student_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('mentor_id')->constrained('mentor_profiles')->restrictOnDelete();
            $table->string('qr_token', 64)->unique();
            $table->text('summary');
            $table->dateTime('issued_at');
            $table->timestamps();
        });

        Schema::create('complaints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_session_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('subject');
            $table->text('description');
            $table->string('status', 20)->default('open'); // open | reviewing | resolved
            $table->string('resolution_action', 40)->nullable(); // reschedule | manual_admin_support | dismissed
            $table->text('admin_note')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('resolved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('affiliate_commissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('affiliate_id')->constrained()->restrictOnDelete();
            // UNIQUE mencegah komisi ganda bila webhook Xendit masuk ulang
            $table->foreignId('order_id')->unique()->constrained()->restrictOnDelete();
            $table->decimal('base_net_profit', 12, 2);
            $table->decimal('commission_amount', 12, 2);
            $table->string('status', 20)->default('pending'); // pending | eligible | paid | cancelled
            $table->string('transfer_proof_path')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('mentor_payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mentor_id')->constrained('mentor_profiles')->restrictOnDelete();
            $table->foreignId('class_session_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->string('payout_type', 30); // teaching | branch_commission
            $table->decimal('amount', 12, 2);
            $table->string('status', 20)->default('pending'); // pending | held | paid
            $table->text('hold_reason')->nullable();
            $table->string('transfer_proof_path')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('paid_at')->nullable();
            $table->timestamps();

            $table->index(['mentor_id', 'payout_type', 'status']);
        });

        Schema::create('disciplinary_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_session_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action_type', 30); // warning | temp_block | close_account
            $table->text('reason');
            $table->dateTime('ends_at')->nullable();
            $table->foreignId('issued_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('disciplinary_actions');
        Schema::dropIfExists('mentor_payouts');
        Schema::dropIfExists('affiliate_commissions');
        Schema::dropIfExists('complaints');
        Schema::dropIfExists('student_reports');
        Schema::dropIfExists('materials');
    }
};
