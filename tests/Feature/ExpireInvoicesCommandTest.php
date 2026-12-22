<?php

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Models\Branch;
use App\Models\BranchClass;
use App\Models\ClassSession;
use App\Models\Order;
use App\Models\Package;
use App\Models\Payment;
use App\Models\User;
use Database\Seeders\BimbelFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(BimbelFoundationSeeder::class);
});

it('expires overdue pending invoices, releases seats, cancels sessions, increments unpaid_fail_count, and skips paused waiting_verification invoices', function () {
    $studentOverdue = User::factory()->create(['unpaid_fail_count' => 0]);
    $studentPaused = User::factory()->create(['unpaid_fail_count' => 0]);

    $package = Package::query()->create([
        'name' => 'Reguler Expire',
        'slug' => 'reguler-expire',
        'class_type' => 'reguler',
        'grade_level' => 'SD',
        'session_count' => 2,
        'price' => '200000.00',
        'is_active' => true,
    ]);
    $branch = Branch::query()->create([
        'name' => 'Cabang Pusat',
        'is_central' => true,
        'address' => 'Jl. Pusat',
        'lat' => '-6.2000000',
        'lng' => '106.8166667',
        'capacity' => 10,
        'status' => 'approved',
    ]);
    $branchClass = BranchClass::query()->create([
        'branch_id' => $branch->id,
        'package_id' => $package->id,
        'title' => 'Kelas Reguler',
        'day_schedule' => 'Sabtu 09:00',
        'seat_capacity' => 5,
        'seats_taken' => 2,
        'status' => 'approved',
    ]);

    /** @var Order $overdueOrder */
    $overdueOrder = $studentOverdue->studentOrders()->create([
        'order_code' => 'ORD-EXP-1',
        'package_id' => $package->id,
        'branch_id' => $branch->id,
        'branch_class_id' => $branchClass->id,
        'class_type' => 'reguler',
        'grade_level' => 'SD',
        'base_price' => '200000.00',
        'total_amount' => '200000.00',
        'total_sessions' => 2,
        'remaining_sessions' => 2,
        'status' => 'awaiting_payment',
    ]);
    ClassSession::query()->create([
        'order_id' => $overdueOrder->id,
        'branch_class_id' => $branchClass->id,
        'session_number' => 1,
        'scheduled_at' => now()->addDays(2),
        'status' => 'scheduled',
    ]);
    $overdueInvoice = $studentOverdue->invoices()->create([
        'invoice_number' => 'INV-EXP-1',
        'order_id' => $overdueOrder->id,
        'amount' => '200000.00',
        'status' => InvoiceStatus::Pending,
        'payment_deadline_at' => now()->subMinutes(5),
    ]);
    $overduePayment = Payment::query()->create([
        'invoice_id' => $overdueInvoice->id,
        'student_id' => $studentOverdue->id,
        'method' => PaymentMethod::Xendit,
        'amount' => '200000.00',
        'status' => 'pending',
        'external_reference' => 'INV-EXP-1-REF',
    ]);

    /** @var Order $pausedOrder */
    $pausedOrder = $studentPaused->studentOrders()->create([
        'order_code' => 'ORD-PAUSE-1',
        'package_id' => $package->id,
        'branch_id' => $branch->id,
        'branch_class_id' => $branchClass->id,
        'class_type' => 'reguler',
        'grade_level' => 'SD',
        'base_price' => '200000.00',
        'total_amount' => '200000.00',
        'total_sessions' => 2,
        'remaining_sessions' => 2,
        'status' => 'awaiting_payment',
    ]);
    ClassSession::query()->create([
        'order_id' => $pausedOrder->id,
        'branch_class_id' => $branchClass->id,
        'session_number' => 1,
        'scheduled_at' => now()->addDays(2),
        'status' => 'scheduled',
    ]);
    $pausedInvoice = $studentPaused->invoices()->create([
        'invoice_number' => 'INV-PAUSE-1',
        'order_id' => $pausedOrder->id,
        'amount' => '200000.00',
        'status' => InvoiceStatus::WaitingVerification,
        'payment_deadline_at' => now()->subMinutes(30),
        'deadline_paused_at' => now()->subMinutes(40),
    ]);

    $this->artisan('invoices:expire')
        ->expectsOutput('Tagihan dibatalkan: 1')
        ->assertSuccessful();

    expect($overdueInvoice->fresh()->status)->toBe(InvoiceStatus::Expired)
        ->and($overduePayment->fresh()->status)->toBe('expired')
        ->and($overdueOrder->fresh()->status)->toBe('expired')
        ->and(ClassSession::query()->where('order_id', $overdueOrder->id)->first()->status)->toBe('cancelled')
        ->and($branchClass->fresh()->seats_taken)->toBe(1)
        ->and($studentOverdue->fresh()->unpaid_fail_count)->toBe(1);

    // Paused waiting_verification invoice must stay untouched
    expect($pausedInvoice->fresh()->status)->toBe(InvoiceStatus::WaitingVerification)
        ->and($pausedOrder->fresh()->status)->toBe('awaiting_payment')
        ->and(ClassSession::query()->where('order_id', $pausedOrder->id)->first()->status)->toBe('scheduled')
        ->and($studentPaused->fresh()->unpaid_fail_count)->toBe(0);
});
