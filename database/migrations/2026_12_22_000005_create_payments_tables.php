<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 40)->unique();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('student_id')->constrained('users')->restrictOnDelete();
            $table->decimal('amount', 12, 2);
            // Status: pending | waiting_verification | paid | expired
            $table->string('status', 30)->default('pending');
            $table->dateTime('payment_deadline_at');
            // Diisi saat bukti transfer manual diunggah agar tidak ikut batal otomatis
            $table->dateTime('deadline_paused_at')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->dateTime('expired_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'payment_deadline_at']);
            $table->index(['student_id', 'status']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->restrictOnDelete();
            // Hanya 2 metode: xendit | manual_transfer
            $table->string('method', 20);
            $table->decimal('amount', 12, 2);
            $table->string('status', 20)->default('pending'); // pending | paid | failed | expired
            $table->string('external_reference', 120)->nullable()->unique();
            $table->json('provider_payload')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->timestamps();

            $table->index(['invoice_id', 'method', 'status']);
        });

        Schema::create('manual_transfer_proofs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->string('proof_path');
            $table->decimal('claimed_amount', 12, 2);
            $table->decimal('verified_amount', 12, 2)->nullable();
            // pending | approved | underpaid | rejected
            $table->string('status', 20)->default('pending');
            $table->text('admin_note')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('verified_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('manual_transfer_proofs');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('invoices');
    }
};
