<?php

use App\Enums\InvoiceStatus;
use App\Models\Branch;
use App\Models\Invoice;
use App\Models\MentorProfile;
use App\Models\Order;
use App\Models\Package;
use App\Models\StudentReport;
use App\Models\User;
use App\Services\ReportQrService;
use Database\Seeders\BimbelFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(BimbelFoundationSeeder::class);
});

/**
 * @return array{
 *     student: User,
 *     otherStudent: User,
 *     mentorUser: User,
 *     order: Order,
 *     invoice: Invoice,
 *     report: StudentReport,
 * }
 */
function makeReportQrScenario(InvoiceStatus $invoiceStatus = InvoiceStatus::Paid): array
{
    $student = User::factory()->create([
        'phone_wa' => '6281299988877',
    ]);
    $student->assignRole('siswa');

    $otherStudent = User::factory()->create();
    $otherStudent->assignRole('siswa');

    $mentorUser = User::factory()->create();
    $mentorUser->assignRole('mentor');

    /** @var MentorProfile $mentorProfile */
    $mentorProfile = MentorProfile::query()->create([
        'user_id' => $mentorUser->id,
        'status' => 'approved',
    ]);

    /** @var Package $package */
    $package = Package::query()->create([
        'name' => 'Privat Rapor QR',
        'slug' => 'privat-rapor-qr-'.str()->random(6),
        'class_type' => 'privat',
        'grade_level' => 'SD',
        'session_count' => 4,
        'price' => '300000.00',
        'is_active' => true,
    ]);

    /** @var Branch $branch */
    $branch = Branch::query()->create([
        'name' => 'Cabang Pusat QR',
        'is_central' => true,
        'address' => 'Jl. Pusat',
        'lat' => '-6.2000000',
        'lng' => '106.8166667',
        'capacity' => 10,
        'status' => 'approved',
    ]);

    /** @var Order $order */
    $order = $student->studentOrders()->create([
        'order_code' => 'ORD-QR-'.str()->upper(str()->random(6)),
        'package_id' => $package->id,
        'branch_id' => $branch->id,
        'mentor_id' => $mentorProfile->id,
        'class_type' => 'privat',
        'grade_level' => 'SD',
        'student_address' => 'Jl. Rahasia Privat No. 99',
        'student_lat' => '-6.2345678',
        'student_lng' => '106.8765432',
        'base_price' => '300000.00',
        'total_amount' => '300000.00',
        'total_sessions' => 4,
        'remaining_sessions' => 3,
        'status' => $invoiceStatus === InvoiceStatus::Paid ? 'active' : 'awaiting_payment',
    ]);

    /** @var Invoice $invoice */
    $invoice = $student->invoices()->create([
        'invoice_number' => 'INV-QR-'.str()->upper(str()->random(6)),
        'order_id' => $order->id,
        'amount' => '300000.00',
        'status' => $invoiceStatus,
        'payment_deadline_at' => now()->addHours(2),
        'paid_at' => $invoiceStatus === InvoiceStatus::Paid ? now() : null,
    ]);

    /** @var StudentReport $report */
    $report = StudentReport::query()->create([
        'order_id' => $order->id,
        'student_id' => $student->id,
        'mentor_id' => $mentorProfile->id,
        'qr_token' => app(ReportQrService::class)->generateToken(),
        'summary' => 'Perkembangan belajar matematika sangat baik.',
        'issued_at' => now(),
    ]);

    return compact('student', 'otherStudent', 'mentorUser', 'order', 'invoice', 'report');
}

it('generates a secure token, verification url, and valid svg qr code', function () {
    $scenario = makeReportQrScenario();
    $service = app(ReportQrService::class);

    $token = $service->generateToken();
    $svg = $service->svg($scenario['report'], 180);

    expect(strlen($token))->toBe(48)
        ->and($service->verificationUrl($scenario['report']))
        ->toBe(route('reports.verify', ['token' => $scenario['report']->qr_token]))
        ->and($svg)->toContain('<svg')
        ->and($svg)->toContain('</svg>');
});

it('shows public report verification without leaking private contact or address data', function () {
    $scenario = makeReportQrScenario(InvoiceStatus::Paid);

    $this->get(route('reports.verify', ['token' => $scenario['report']->qr_token]))
        ->assertOk()
        ->assertSee('Verifikasi Rapor Resmi')
        ->assertSee('Valid')
        ->assertSee($scenario['student']->name)
        ->assertSee('SD')
        ->assertDontSee('6281299988877')
        ->assertDontSee('Jl. Rahasia Privat No. 99')
        ->assertDontSee('-6.2345678')
        ->assertDontSee('106.8765432');
});

it('returns 404 for unknown report verification tokens', function () {
    $this->get(route('reports.verify', ['token' => 'token-acak-tidak-valid']))
        ->assertNotFound();
});

it('authorizes qr svg downloads strictly for paid owners and assigned mentors', function () {
    $scenario = makeReportQrScenario(InvoiceStatus::Paid);
    $downloadUrl = route('student.reports.qr', $scenario['report']);

    $this->get($downloadUrl)
        ->assertRedirect(route('login'));

    $this->actingAs($scenario['otherStudent'])
        ->get($downloadUrl)
        ->assertForbidden();

    $response = $this->actingAs($scenario['student'])
        ->get($downloadUrl)
        ->assertOk()
        ->assertHeader('Content-Type', 'image/svg+xml; charset=UTF-8')
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    expect($response->getContent())->toContain('<svg');

    $this->actingAs($scenario['mentorUser'])
        ->get($downloadUrl)
        ->assertOk();
});

it('blocks student from downloading report qr before invoice is paid', function () {
    $scenario = makeReportQrScenario(InvoiceStatus::Pending);

    $this->actingAs($scenario['student'])
        ->get(route('student.reports.qr', $scenario['report']))
        ->assertForbidden();
});
