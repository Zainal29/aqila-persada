<?php

use App\Enums\InvoiceStatus;
use App\Models\Branch;
use App\Models\ClassSession;
use App\Models\Invoice;
use App\Models\Material;
use App\Models\MentorProfile;
use App\Models\Order;
use App\Models\Package;
use App\Models\SessionTracking;
use App\Models\StudentReport;
use App\Models\User;
use App\Services\ReportQrService;
use Database\Seeders\BimbelFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(BimbelFoundationSeeder::class);
});

/**
 * @return array{
 *     student: User,
 *     otherStudent: User,
 *     mentorUser: User,
 *     mentorProfile: MentorProfile,
 *     package: Package,
 *     branch: Branch,
 *     order: Order,
 *     invoice: Invoice,
 * }
 */
function makeStudentDashboardFixture(
    InvoiceStatus $invoiceStatus = InvoiceStatus::Paid,
    string $classType = 'privat',
    string $gradeLevel = 'SD',
): array {
    $student = User::factory()->create();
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
        'name' => 'Paket Siswa '.$gradeLevel,
        'slug' => 'paket-siswa-'.str()->random(6),
        'class_type' => $classType,
        'grade_level' => $gradeLevel,
        'session_count' => 4,
        'price' => '250000.00',
        'is_active' => true,
    ]);

    /** @var Branch $branch */
    $branch = Branch::query()->create([
        'name' => 'Cabang Pusat Siswa',
        'is_central' => true,
        'address' => 'Jl. Pusat No. 1',
        'lat' => '-6.2000000',
        'lng' => '106.8166667',
        'capacity' => 15,
        'status' => 'approved',
    ]);

    /** @var Order $order */
    $order = $student->studentOrders()->create([
        'order_code' => 'ORD-DASH-'.str()->upper(str()->random(6)),
        'package_id' => $package->id,
        'branch_id' => $branch->id,
        'mentor_id' => $mentorProfile->id,
        'class_type' => $classType,
        'grade_level' => $gradeLevel,
        'student_address' => $classType === 'privat' ? 'Jl. Rumah Siswa No. 12' : null,
        'student_lat' => $classType === 'privat' ? '-6.2150000' : null,
        'student_lng' => $classType === 'privat' ? '106.8350000' : null,
        'base_price' => '250000.00',
        'total_amount' => '250000.00',
        'total_sessions' => 4,
        'remaining_sessions' => 4,
        'status' => $invoiceStatus === InvoiceStatus::Paid ? 'active' : 'awaiting_payment',
    ]);

    /** @var Invoice $invoice */
    $invoice = $student->invoices()->create([
        'invoice_number' => 'INV-DASH-'.str()->upper(str()->random(6)),
        'order_id' => $order->id,
        'amount' => '250000.00',
        'status' => $invoiceStatus,
        'payment_deadline_at' => now()->addHours(2),
        'deadline_paused_at' => $invoiceStatus === InvoiceStatus::WaitingVerification ? now() : null,
        'paid_at' => $invoiceStatus === InvoiceStatus::Paid ? now() : null,
    ]);

    return compact('student', 'otherStudent', 'mentorUser', 'mentorProfile', 'package', 'branch', 'order', 'invoice');
}

it('redirects guests away from all student dashboard routes', function (string $routeName) {
    $this->get(route($routeName))
        ->assertRedirect(route('login'));
})->with([
    'student.dashboard',
    'student.sessions',
    'student.tracking',
    'student.invoices',
    'student.materials',
    'student.complaints',
    'student.affiliate',
]);

it('renders student dashboard summary for locked and unlocked payment states', function () {
    $fixture = makeStudentDashboardFixture(InvoiceStatus::Pending);

    $this->actingAs($fixture['student'])
        ->get(route('student.dashboard'))
        ->assertOk()
        ->assertSee('Terkunci')
        ->assertSee($fixture['invoice']->invoice_number)
        ->assertSee(route('payment.show', $fixture['invoice']));

    $fixture['invoice']->update([
        'status' => InvoiceStatus::Paid,
        'paid_at' => now(),
    ]);
    $fixture['order']->update(['status' => 'active']);

    $this->actingAs($fixture['student'])
        ->get(route('student.dashboard'))
        ->assertOk()
        ->assertSee('Terbuka')
        ->assertSee('4');
});

it('lists only the authenticated student invoices including paused status', function () {
    $fixture = makeStudentDashboardFixture(InvoiceStatus::WaitingVerification);
    $otherFixture = makeStudentDashboardFixture(InvoiceStatus::Pending);

    $this->actingAs($fixture['student'])
        ->get(route('student.invoices'))
        ->assertOk()
        ->assertSee($fixture['invoice']->invoice_number)
        ->assertSee('Menunggu Verifikasi')
        ->assertSee('Batas waktu ditahan (menunggu verifikasi Admin Pusat)')
        ->assertDontSee($otherFixture['invoice']->invoice_number);
});

it('keeps materials and reports locked before payment and unlocks matching content after payment', function () {
    Storage::fake('local');
    Storage::disk('local')->put('materials/modul-sd.pdf', '%PDF-1.4 dummy content');

    $fixture = makeStudentDashboardFixture(InvoiceStatus::Pending, 'privat', 'SD');

    /** @var Material $packageMaterial */
    $packageMaterial = Material::query()->create([
        'package_id' => $fixture['package']->id,
        'grade_level' => 'SD',
        'title' => 'Modul Khusus Paket SD',
        'file_path' => 'materials/modul-sd.pdf',
        'content' => 'Ringkasan aljabar dasar.',
        'is_published' => true,
    ]);

    Material::query()->create([
        'package_id' => null,
        'grade_level' => 'SD',
        'title' => 'Modul Umum Jenjang SD',
        'content' => 'Latihan soal bersama.',
        'is_published' => true,
    ]);

    Material::query()->create([
        'package_id' => $fixture['package']->id,
        'grade_level' => 'SD',
        'title' => 'Draft Materi Rahasia',
        'is_published' => false,
    ]);

    Material::query()->create([
        'package_id' => null,
        'grade_level' => 'SMP',
        'title' => 'Modul Jenjang SMP Lain',
        'is_published' => true,
    ]);

    /** @var StudentReport $report */
    $report = StudentReport::query()->create([
        'order_id' => $fixture['order']->id,
        'student_id' => $fixture['student']->id,
        'mentor_id' => $fixture['mentorProfile']->id,
        'qr_token' => app(ReportQrService::class)->generateToken(),
        'summary' => 'Evaluasi Bab 1 sangat memuaskan.',
        'issued_at' => now(),
    ]);

    // Locked before paid
    $this->actingAs($fixture['student'])
        ->get(route('student.materials'))
        ->assertOk()
        ->assertSee('Akses Terkunci')
        ->assertDontSee('Modul Khusus Paket SD')
        ->assertDontSee('Evaluasi Bab 1 sangat memuaskan.');

    $this->actingAs($fixture['student'])
        ->get(route('student.materials.download', $packageMaterial))
        ->assertForbidden();

    // Unlock after paid
    $fixture['invoice']->update([
        'status' => InvoiceStatus::Paid,
        'paid_at' => now(),
    ]);
    $fixture['order']->update(['status' => 'active']);

    $this->actingAs($fixture['student'])
        ->get(route('student.materials'))
        ->assertOk()
        ->assertSee('Modul Khusus Paket SD')
        ->assertSee('Modul Umum Jenjang SD')
        ->assertDontSee('Draft Materi Rahasia')
        ->assertDontSee('Modul Jenjang SMP Lain')
        ->assertSee('Evaluasi Bab 1 sangat memuaskan.')
        ->assertSee('<svg', false)
        ->assertSee(route('student.reports.qr', $report))
        ->assertSee(route('reports.verify', $report->qr_token));

    $this->actingAs($fixture['student'])
        ->get(route('student.materials.download', $packageMaterial))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    $this->actingAs($fixture['otherStudent'])
        ->get(route('student.materials.download', $packageMaterial))
        ->assertForbidden();

    Storage::disk('local')->delete('materials/modul-sd.pdf');

    $this->actingAs($fixture['student'])
        ->get(route('student.materials.download', $packageMaterial))
        ->assertNotFound();
});

it('shows empty state when no paid private session is departing and renders latest tracking coordinates when active', function () {
    $unpaid = makeStudentDashboardFixture(InvoiceStatus::Pending, 'privat', 'SD');
    ClassSession::query()->create([
        'order_id' => $unpaid['order']->id,
        'mentor_id' => $unpaid['mentorProfile']->id,
        'session_number' => 1,
        'scheduled_at' => now()->addHour(),
        'mentor_response' => 'accepted',
        'status' => 'departing',
        'departed_at' => now(),
    ]);

    $this->actingAs($unpaid['student'])
        ->get(route('student.tracking'))
        ->assertOk()
        ->assertSee('Belum ada sesi Privat yang sedang berangkat');

    $paid = makeStudentDashboardFixture(InvoiceStatus::Paid, 'privat', 'SD');
    /** @var ClassSession $session */
    $session = ClassSession::query()->create([
        'order_id' => $paid['order']->id,
        'mentor_id' => $paid['mentorProfile']->id,
        'session_number' => 1,
        'scheduled_at' => now()->addHour(),
        'mentor_response' => 'accepted',
        'status' => 'departing',
        'departed_at' => now(),
    ]);

    SessionTracking::query()->create([
        'class_session_id' => $session->id,
        'mentor_id' => $paid['mentorProfile']->id,
        'lat' => '-6.2011111',
        'lng' => '106.8211111',
        'is_out_of_radius' => false,
        'recorded_at' => now()->subMinutes(5),
    ]);

    SessionTracking::query()->create([
        'class_session_id' => $session->id,
        'mentor_id' => $paid['mentorProfile']->id,
        'lat' => '-6.2122222',
        'lng' => '106.8322222',
        'is_out_of_radius' => false,
        'recorded_at' => now()->subMinute(),
    ]);

    $this->actingAs($paid['student'])
        ->get(route('student.tracking'))
        ->assertOk()
        ->assertSee('-6.2122222')
        ->assertSee('106.8322222')
        ->assertSee($paid['mentorUser']->name);

    Livewire::actingAs($paid['student'])
        ->test('pages::student.tracking')
        ->call('refreshTracking')
        ->assertDispatched(
            'tracking-position-updated',
            mentorLat: -6.2122222,
            mentorLng: 106.8322222,
            studentLat: -6.215,
            studentLng: 106.835,
        );
});

it('prefills affiliate code on booking page from ref query parameter', function () {
    Livewire::withQueryParams(['ref' => 'AQREF123'])
        ->test('pages::booking.create')
        ->assertSet('affiliateCode', 'AQREF123');
});
