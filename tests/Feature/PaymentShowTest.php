<?php

use App\Enums\InvoiceStatus;
use App\Models\Branch;
use App\Models\Invoice;
use App\Models\Package;
use App\Models\User;
use Database\Seeders\BimbelFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(BimbelFoundationSeeder::class);
});

it('authorizes invoice view strictly for owner, redirects guests, and denies other students', function () {
    $owner = User::factory()->create();
    $owner->assignRole('siswa');

    $otherStudent = User::factory()->create();
    $otherStudent->assignRole('siswa');

    $package = Package::query()->create([
        'name' => 'Privat Tagihan',
        'slug' => 'privat-tagihan',
        'class_type' => 'privat',
        'grade_level' => 'SD',
        'session_count' => 2,
        'price' => '250000.00',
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
    $order = $owner->studentOrders()->create([
        'order_code' => 'ORD-SHOW-001',
        'package_id' => $package->id,
        'branch_id' => $branch->id,
        'class_type' => 'privat',
        'grade_level' => 'SD',
        'student_address' => 'Jl. Privat No. 7',
        'student_lat' => '-6.2100000',
        'student_lng' => '106.8200000',
        'base_price' => '250000.00',
        'total_amount' => '250000.00',
        'total_sessions' => 2,
        'remaining_sessions' => 2,
        'status' => 'awaiting_payment',
    ]);
    /** @var Invoice $invoice */
    $invoice = $owner->invoices()->create([
        'invoice_number' => 'INV-SHOW-001',
        'order_id' => $order->id,
        'amount' => '250000.00',
        'status' => InvoiceStatus::Pending,
        'payment_deadline_at' => now()->addHours(2),
    ]);

    // Guest redirected to login
    $this->get(route('payment.show', $invoice))
        ->assertRedirect(route('login'));

    // Other student forbidden
    $this->actingAs($otherStudent)
        ->get(route('payment.show', $invoice))
        ->assertForbidden();

    // Owner allowed and sees invoice details
    $this->actingAs($owner)
        ->get(route('payment.show', $invoice))
        ->assertOk()
        ->assertSee('INV-SHOW-001')
        ->assertSee('ORD-SHOW-001')
        ->assertSee('Menunggu Pembayaran')
        ->assertSee('Rp 250.000')
        ->assertSee('Xendit (Otomatis)')
        ->assertSee('Transfer Manual');
});
