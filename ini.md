

===== tests/Feature/ReportQrTest.php =====
<?php

test('example', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
});


===== tests/Feature/StudentDashboardTest.php =====
<?php

test('example', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
});


===== tests/Feature/StudentOperationsTest.php =====
<?php

test('example', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
});


===== tests/Feature/PaymentShowTest.php =====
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


===== app/Services/ReportQrService.php =====
<?php

namespace App\Services;

use App\Models\StudentReport;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Str;

class ReportQrService
{
    public function generateToken(): string
    {
        return Str::random(48);
    }

    public function verificationUrl(StudentReport $report): string
    {
        return route('reports.verify', ['token' => $report->qr_token]);
    }

    /**
     * Hasilkan QR code format SVG (tidak memerlukan ekstensi GD).
     */
    public function svg(StudentReport $report, int $size = 200): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle(max(64, $size), margin: 2),
            new SvgImageBackEnd,
        );

        $writer = new Writer($renderer);

        return $writer->writeString($this->verificationUrl($report));
    }
}


===== app/Services/StudentOperationsService.php =====
<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Models\Affiliate;
use App\Models\ClassSession;
use App\Models\Complaint;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StudentOperationsService
{
    /**
     * Ubah jadwal sesi milik siswa sendiri yang pesanan/tagihannya sudah aktif & lunas.
     *
     * @throws ValidationException
     */
    public function rescheduleSession(
        User $student,
        ClassSession $session,
        CarbonInterface $newScheduledAt,
        ?string $note = null,
    ): ClassSession {
        return DB::transaction(function () use ($student, $session, $newScheduledAt, $note): ClassSession {
            /** @var ClassSession $lockedSession */
            $lockedSession = ClassSession::query()
                ->lockForUpdate()
                ->findOrFail($session->id);

            /** @var Order $order */
            $order = Order::query()
                ->with('latestInvoice')
                ->lockForUpdate()
                ->findOrFail($lockedSession->order_id);

            $this->assertStudentOwnsPaidOrder($student, $order);

            if (! in_array($lockedSession->status, ['scheduled', 'rescheduled'], true)) {
                throw ValidationException::withMessages([
                    'session' => 'Sesi ini tidak dapat diubah jadwalnya karena sudah berjalan, selesai, atau dibatalkan.',
                ]);
            }

            if ($newScheduledAt->lessThanOrEqualTo(now())) {
                throw ValidationException::withMessages([
                    'scheduled_at' => 'Jadwal baru harus berada di masa depan.',
                ]);
            }

            $lockedSession->scheduled_at = $newScheduledAt;
            $lockedSession->status = 'rescheduled';
            $lockedSession->mentor_response = 'pending';

            $cleanNote = trim((string) ($note ?? ''));
            if ($cleanNote !== '') {
                $lockedSession->attendance_note = $cleanNote;
            }

            $lockedSession->save();

            return $lockedSession;
        });
    }

    /**
     * Batalkan sesi yang belum selesai/batal (tanpa fitur uang kembali).
     *
     * @throws ValidationException
     */
    public function cancelSession(User $student, ClassSession $session, string $reason): ClassSession
    {
        $cleanReason = trim($reason);

        if ($cleanReason === '') {
            throw ValidationException::withMessages([
                'reason' => 'Alasan pembatalan sesi wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($student, $session, $cleanReason): ClassSession {
            /** @var ClassSession $lockedSession */
            $lockedSession = ClassSession::query()
                ->lockForUpdate()
                ->findOrFail($session->id);

            /** @var Order $order */
            $order = Order::query()
                ->with('latestInvoice')
                ->lockForUpdate()
                ->findOrFail($lockedSession->order_id);

            if ($order->student_id !== $student->id) {
                throw ValidationException::withMessages([
                    'session' => 'Anda tidak berhak membatalkan sesi milik siswa lain.',
                ]);
            }

            if (! in_array($lockedSession->status, ['scheduled', 'rescheduled'], true)) {
                throw ValidationException::withMessages([
                    'session' => 'Sesi ini tidak dapat dibatalkan karena sudah berjalan, selesai, atau sudah dibatalkan.',
                ]);
            }

            $lockedSession->status = 'cancelled';
            $lockedSession->attendance_note = 'Dibatalkan siswa: '.$cleanReason.' (Penjadwalan ulang atau bantuan darurat ditangani Admin Pusat, tanpa uang kembali di dalam sistem.)';
            $lockedSession->save();

            return $lockedSession;
        });
    }

    /**
     * Ajukan pergantian mentor melalui tabel complaints agar diverifikasi Admin Pusat.
     *
     * @throws ValidationException
     */
    public function requestMentorChange(User $student, ClassSession $session, string $reason): Complaint
    {
        $cleanReason = trim($reason);

        if ($cleanReason === '') {
            throw ValidationException::withMessages([
                'reason' => 'Alasan permintaan ganti mentor wajib diisi.',
            ]);
        }

        $session->loadMissing('order');
        $order = $session->order;

        if (! $order instanceof Order || $order->student_id !== $student->id) {
            throw ValidationException::withMessages([
                'session' => 'Anda tidak berhak mengajukan ganti mentor untuk sesi ini.',
            ]);
        }

        return Complaint::query()->create([
            'order_id' => $order->id,
            'class_session_id' => $session->id,
            'user_id' => $student->id,
            'subject' => 'Permintaan Ganti Mentor - Sesi #'.$session->session_number,
            'description' => $cleanReason,
            'status' => 'open',
        ]);
    }

    /**
     * Kirim keluhan sesi/pesanan dari Dashboard Siswa.
     *
     * @throws ValidationException
     */
    public function submitComplaint(
        User $student,
        Order $order,
        ?ClassSession $session,
        string $subject,
        string $description,
    ): Complaint {
        $validator = Validator::make([
            'subject' => trim($subject),
            'description' => trim($description),
        ], [
            'subject' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:2000'],
        ], [
            'subject.required' => 'Judul keluhan wajib diisi.',
            'description.required' => 'Deskripsi keluhan wajib diisi.',
        ]);

        $validated = $validator->validate();

        if ($order->student_id !== $student->id) {
            throw ValidationException::withMessages([
                'order_id' => 'Pesanan tidak ditemukan atau bukan milik Anda.',
            ]);
        }

        if ($session instanceof ClassSession && $session->order_id !== $order->id) {
            throw ValidationException::withMessages([
                'class_session_id' => 'Sesi yang dipilih tidak termasuk dalam pesanan tersebut.',
            ]);
        }

        return Complaint::query()->create([
            'order_id' => $order->id,
            'class_session_id' => $session?->id,
            'user_id' => $student->id,
            'subject' => (string) $validated['subject'],
            'description' => (string) $validated['description'],
            'status' => 'open',
        ]);
    }

    /**
     * Daftarkan atau ajukan ulang akun afiliator (menghormati UNIQUE affiliates.user_id).
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function applyAffiliate(User $student, array $data): Affiliate
    {
        $validator = Validator::make([
            'phone_wa' => $data['phone_wa'] ?? null,
            'bank_name' => trim((string) ($data['bank_name'] ?? '')),
            'bank_account_number' => trim((string) ($data['bank_account_number'] ?? '')),
            'bank_account_name' => trim((string) ($data['bank_account_name'] ?? '')),
        ], [
            'phone_wa' => ['nullable', 'string', 'max:30'],
            'bank_name' => ['required', 'string', 'max:60'],
            'bank_account_number' => ['required', 'string', 'max:50'],
            'bank_account_name' => ['required', 'string', 'max:255'],
        ], [
            'bank_name.required' => 'Nama bank wajib diisi.',
            'bank_account_number.required' => 'Nomor rekening wajib diisi.',
            'bank_account_name.required' => 'Nama pemilik rekening wajib diisi.',
        ]);

        $validated = $validator->validate();
        $normalizedPhone = null;

        if (filled($validated['phone_wa'] ?? null)) {
            $normalizedPhone = BookingService::normalizeIndonesianPhone((string) $validated['phone_wa']);
        }

        $accountDigits = self::normalizeAccountDigits((string) $validated['bank_account_number']);

        if ($accountDigits === '') {
            throw ValidationException::withMessages([
                'bank_account_number' => 'Nomor rekening harus berisi angka yang valid.',
            ]);
        }

        return DB::transaction(function () use ($student, $validated, $normalizedPhone, $accountDigits): Affiliate {
            /** @var User $lockedUser */
            $lockedUser = User::query()
                ->lockForUpdate()
                ->findOrFail($student->id);

            $existing = Affiliate::query()
                ->lockForUpdate()
                ->where('user_id', $lockedUser->id)
                ->first();

            if ($existing instanceof Affiliate && $existing->status !== 'rejected') {
                $statusMessage = match ($existing->status) {
                    'approved' => 'Akun Anda sudah terdaftar dan disetujui sebagai afiliator.',
                    'pending' => 'Pengajuan afiliator Anda sedang menunggu pemeriksaan Admin Pusat.',
                    'blocked' => 'Akun afiliator Anda sedang diblokir.',
                    default => 'Anda sudah memiliki data afiliator aktif.',
                };

                throw ValidationException::withMessages([
                    'affiliate' => $statusMessage,
                ]);
            }

            if ($normalizedPhone !== null) {
                $lockedUser->phone_wa = $normalizedPhone;
                $lockedUser->save();
            }

            $duplicateFlag = Affiliate::query()
                ->where('user_id', '!=', $lockedUser->id)
                ->pluck('bank_account_number')
                ->contains(fn (string $number): bool => self::normalizeAccountDigits($number) === $accountDigits);

            if ($existing instanceof Affiliate) {
                $existing->bank_name = (string) $validated['bank_name'];
                $existing->bank_account_number = (string) $validated['bank_account_number'];
                $existing->bank_account_name = (string) $validated['bank_account_name'];
                $existing->status = 'pending';
                $existing->rejection_reason = null;
                $existing->duplicate_account_flag = $duplicateFlag;
                $existing->verified_by = null;
                $existing->verified_at = null;
                $existing->save();

                return $existing;
            }

            return Affiliate::query()->create([
                'user_id' => $lockedUser->id,
                'referral_code' => $this->generateUniqueReferralCode(),
                'bank_name' => (string) $validated['bank_name'],
                'bank_account_number' => (string) $validated['bank_account_number'],
                'bank_account_name' => (string) $validated['bank_account_name'],
                'status' => 'pending',
                'rejection_reason' => null,
                'duplicate_account_flag' => $duplicateFlag,
            ]);
        });
    }

    public static function normalizeAccountDigits(string $accountNumber): string
    {
        return preg_replace('/\D+/', '', $accountNumber) ?? '';
    }

    /**
     * @throws ValidationException
     */
    private function assertStudentOwnsPaidOrder(User $student, Order $order): void
    {
        if ($order->student_id !== $student->id) {
            throw ValidationException::withMessages([
                'session' => 'Anda tidak berhak mengubah jadwal sesi milik siswa lain.',
            ]);
        }

        $latestInvoice = $order->latestInvoice;

        if ($order->status !== 'active' || ! $latestInvoice instanceof Invoice || $latestInvoice->status !== InvoiceStatus::Paid) {
            throw ValidationException::withMessages([
                'session' => 'Perubahan jadwal hanya dapat dilakukan pada pesanan yang sudah lunas dan aktif.',
            ]);
        }
    }

    private function generateUniqueReferralCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $suffix = '';
            for ($i = 0; $i < 6; $i++) {
                $suffix .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $code = 'AQ'.$suffix;
        } while (Affiliate::query()->where('referral_code', $code)->exists());

        return Str::upper($code);
    }
}


===== app/Http/Controllers/MaterialFileController.php =====
<?php

namespace App\Http\Controllers;

use App\Models\Material;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MaterialFileController extends Controller
{
    public function download(Material $material): BinaryFileResponse
    {
        Gate::authorize('view', $material);

        $disk = Storage::disk('local');

        if ($material->file_path === null || $material->file_path === '' || ! $disk->exists($material->file_path)) {
            abort(404);
        }

        return response()->download($disk->path($material->file_path), basename($material->file_path), [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}


===== app/Http/Controllers/ReportVerificationController.php =====
<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\StudentReport;
use App\Models\User;
use App\Services\ReportQrService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class ReportVerificationController extends Controller
{
    public function verify(string $token): View
    {
        $report = StudentReport::query()
            ->with(['student', 'order'])
            ->where('qr_token', $token)
            ->first();

        if (! $report instanceof StudentReport) {
            abort(404);
        }

        $student = $report->student;
        $order = $report->order;

        return view('reports.verify', [
            'report' => $report,
            'studentName' => $student instanceof User ? $student->name : '-',
            'gradeLevel' => $order instanceof Order ? $order->grade_level : '-',
            'orderStatus' => $order instanceof Order ? $order->status : '-',
            'issuedAt' => $report->issued_at,
        ]);
    }

    public function downloadQr(StudentReport $report, ReportQrService $qrService): Response
    {
        Gate::authorize('view', $report);

        $svg = $qrService->svg($report, 320);
        $filename = 'rapor-qr-'.$report->id.'.svg';

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}


===== app/Policies/StudentReportPolicy.php =====
<?php

namespace App\Policies;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\MentorProfile;
use App\Models\Order;
use App\Models\StudentReport;
use App\Models\User;

class StudentReportPolicy
{
    public function viewAny(User $user): bool
    {
        return ! $user->isBlocked()
            && $user->hasAnyRole(['pemilik', 'staf_jaga', 'siswa', 'mentor']);
    }

    public function view(User $user, StudentReport $report): bool
    {
        if ($user->isBlocked()) {
            return false;
        }

        if ($user->hasAnyRole(['pemilik', 'staf_jaga'])) {
            return true;
        }

        $report->loadMissing('order.latestInvoice');
        $order = $report->order;

        if ($order instanceof Order && $order->mentor_id !== null) {
            $mentorProfile = $user->mentorProfile;

            if ($mentorProfile instanceof MentorProfile && $mentorProfile->id === $order->mentor_id) {
                return true;
            }
        }

        if ($report->student_id === $user->id && $order instanceof Order) {
            $latestInvoice = $order->latestInvoice;

            return $latestInvoice instanceof Invoice && $latestInvoice->status === InvoiceStatus::Paid;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return ! $user->isBlocked()
            && $user->hasAnyRole(['pemilik', 'mentor']);
    }

    public function update(User $user, StudentReport $report): bool
    {
        return ! $user->isBlocked()
            && $user->hasRole('pemilik');
    }

    public function delete(User $user, StudentReport $report): bool
    {
        return ! $user->isBlocked()
            && $user->hasRole('pemilik');
    }
}


===== app/Policies/MaterialPolicy.php =====
<?php

namespace App\Policies;

use App\Enums\InvoiceStatus;
use App\Models\Material;
use App\Models\Order;
use App\Models\User;

class MaterialPolicy
{
    public function viewAny(User $user): bool
    {
        return ! $user->isBlocked();
    }

    public function view(User $user, Material $material): bool
    {
        if ($user->isBlocked()) {
            return false;
        }

        if ($user->hasAnyRole(['pemilik', 'staf_jaga', 'staf_konten'])) {
            return true;
        }

        if (! $material->is_published) {
            return false;
        }

        return Order::query()
            ->where('student_id', $user->id)
            ->whereHas('latestInvoice', fn ($query) => $query->where('status', InvoiceStatus::Paid->value))
            ->when(
                $material->package_id !== null,
                fn ($query) => $query->where('package_id', $material->package_id),
                fn ($query) => $query->where('grade_level', $material->grade_level),
            )
            ->exists();
    }

    public function create(User $user): bool
    {
        return ! $user->isBlocked()
            && $user->hasAnyRole(['pemilik', 'staf_konten']);
    }

    public function update(User $user, Material $material): bool
    {
        return ! $user->isBlocked()
            && $user->hasAnyRole(['pemilik', 'staf_konten']);
    }

    public function delete(User $user, Material $material): bool
    {
        return ! $user->isBlocked()
            && $user->hasRole('pemilik');
    }
}


===== app/Policies/ComplaintPolicy.php =====
<?php

namespace App\Policies;

use App\Models\Complaint;
use App\Models\User;

class ComplaintPolicy
{
    public function viewAny(User $user): bool
    {
        return ! $user->isBlocked()
            && $user->hasAnyRole(['pemilik', 'staf_jaga', 'siswa']);
    }

    public function view(User $user, Complaint $complaint): bool
    {
        if ($user->isBlocked()) {
            return false;
        }

        return $complaint->user_id === $user->id
            || $user->hasAnyRole(['pemilik', 'staf_jaga']);
    }

    public function create(User $user): bool
    {
        return ! $user->isBlocked();
    }

    public function update(User $user, Complaint $complaint): bool
    {
        return ! $user->isBlocked()
            && $user->hasAnyRole(['pemilik', 'staf_jaga']);
    }

    public function delete(User $user, Complaint $complaint): bool
    {
        return ! $user->isBlocked()
            && $user->hasRole('pemilik');
    }
}


===== app/Models/SessionTracking.php =====
<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $class_session_id
 * @property int $mentor_id
 * @property string $lat
 * @property string $lng
 * @property bool $is_out_of_radius
 * @property CarbonInterface $recorded_at
 * @property CarbonInterface|null $created_at
 */
class SessionTracking extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'class_session_id',
        'mentor_id',
        'lat',
        'lng',
        'is_out_of_radius',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'lat' => 'decimal:7',
            'lng' => 'decimal:7',
            'is_out_of_radius' => 'boolean',
            'recorded_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ClassSession, $this>
     */
    public function classSession(): BelongsTo
    {
        return $this->belongsTo(ClassSession::class);
    }

    /**
     * @return BelongsTo<MentorProfile, $this>
     */
    public function mentor(): BelongsTo
    {
        return $this->belongsTo(MentorProfile::class, 'mentor_id');
    }
}


===== app/Models/Material.php =====
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int|null $package_id
 * @property string $grade_level
 * @property string $title
 * @property string|null $file_path
 * @property string|null $content
 * @property bool $is_published
 */
class Material extends Model
{
    protected $fillable = [
        'package_id',
        'grade_level',
        'title',
        'file_path',
        'content',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Package, $this>
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }
}


===== app/Models/StudentReport.php =====
<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $order_id
 * @property int $student_id
 * @property int $mentor_id
 * @property string $qr_token
 * @property string $summary
 * @property CarbonInterface $issued_at
 */
class StudentReport extends Model
{
    protected $fillable = [
        'order_id',
        'student_id',
        'mentor_id',
        'qr_token',
        'summary',
        'issued_at',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    /**
     * @return BelongsTo<MentorProfile, $this>
     */
    public function mentor(): BelongsTo
    {
        return $this->belongsTo(MentorProfile::class, 'mentor_id');
    }
}


===== app/Models/Complaint.php =====
<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $order_id
 * @property int|null $class_session_id
 * @property int $user_id
 * @property string $subject
 * @property string $description
 * @property string $status
 * @property string|null $resolution_action
 * @property string|null $admin_note
 * @property int|null $handled_by
 * @property CarbonInterface|null $resolved_at
 */
class Complaint extends Model
{
    protected $fillable = [
        'order_id',
        'class_session_id',
        'user_id',
        'subject',
        'description',
        'status',
        'resolution_action',
        'admin_note',
        'handled_by',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<ClassSession, $this>
     */
    public function classSession(): BelongsTo
    {
        return $this->belongsTo(ClassSession::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}


===== app/Models/Order.php =====
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property string $order_code
 * @property string $class_type
 * @property string $grade_level
 * @property string $base_price
 * @property string $discount_amount
 * @property string $total_amount
 * @property string $status
 * @property bool $is_legacy_data
 */
class Order extends Model
{
    protected $fillable = [
        'order_code',
        'student_id',
        'package_id',
        'branch_id',
        'branch_class_id',
        'mentor_id',
        'affiliate_id',
        'class_type',
        'grade_level',
        'student_address',
        'student_lat',
        'student_lng',
        'distance_km',
        'billable_km',
        'base_price',
        'distance_fee',
        'discount_amount',
        'tax_amount',
        'total_amount',
        'total_sessions',
        'remaining_sessions',
        'status',
        'is_legacy_data',
    ];

    protected function casts(): array
    {
        return [
            'student_lat' => 'decimal:7',
            'student_lng' => 'decimal:7',
            'distance_km' => 'decimal:2',
            'base_price' => 'decimal:2',
            'distance_fee' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'is_legacy_data' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    /**
     * @return BelongsTo<Package, $this>
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * @return BelongsTo<BranchClass, $this>
     */
    public function branchClass(): BelongsTo
    {
        return $this->belongsTo(BranchClass::class);
    }

    /**
     * @return BelongsTo<MentorProfile, $this>
     */
    public function mentor(): BelongsTo
    {
        return $this->belongsTo(MentorProfile::class, 'mentor_id');
    }

    /**
     * @return BelongsTo<Affiliate, $this>
     */
    public function affiliate(): BelongsTo
    {
        return $this->belongsTo(Affiliate::class);
    }

    /**
     * @return HasMany<ClassSession, $this>
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(ClassSession::class);
    }

    /**
     * @return HasOne<Invoice, $this>
     */
    public function latestInvoice(): HasOne
    {
        return $this->hasOne(Invoice::class)->latestOfMany();
    }

    /**
     * @return HasOne<AffiliateCommission, $this>
     */
    public function affiliateCommission(): HasOne
    {
        return $this->hasOne(AffiliateCommission::class);
    }

    /**
     * @return HasMany<StudentReport, $this>
     */
    public function reports(): HasMany
    {
        return $this->hasMany(StudentReport::class);
    }

    /**
     * @return HasMany<Complaint, $this>
     */
    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class);
    }
}


===== app/Models/ClassSession.php =====
<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $order_id
 * @property int|null $mentor_id
 * @property int|null $branch_class_id
 * @property int $session_number
 * @property CarbonInterface $scheduled_at
 * @property string $mentor_response
 * @property string $status
 * @property bool|null $student_present
 * @property string|null $no_show_photo_path
 * @property bool $early_finish_approved_by_parent
 * @property CarbonInterface|null $departed_at
 * @property CarbonInterface|null $arrived_at
 * @property string|null $arrived_lat
 * @property string|null $arrived_lng
 * @property CarbonInterface|null $started_at
 * @property CarbonInterface|null $ended_at
 * @property int|null $actual_minutes
 * @property bool $duration_flagged
 * @property string|null $attendance_note
 */
class ClassSession extends Model
{
    protected $fillable = [
        'order_id',
        'mentor_id',
        'branch_class_id',
        'session_number',
        'scheduled_at',
        'mentor_response',
        'status',
        'student_present',
        'no_show_photo_path',
        'early_finish_approved_by_parent',
        'departed_at',
        'arrived_at',
        'arrived_lat',
        'arrived_lng',
        'started_at',
        'ended_at',
        'actual_minutes',
        'duration_flagged',
        'attendance_note',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'student_present' => 'boolean',
            'early_finish_approved_by_parent' => 'boolean',
            'departed_at' => 'datetime',
            'arrived_at' => 'datetime',
            'arrived_lat' => 'decimal:7',
            'arrived_lng' => 'decimal:7',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'duration_flagged' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<MentorProfile, $this>
     */
    public function mentor(): BelongsTo
    {
        return $this->belongsTo(MentorProfile::class, 'mentor_id');
    }

    /**
     * @return HasMany<SessionTracking, $this>
     */
    public function trackings(): HasMany
    {
        return $this->hasMany(SessionTracking::class);
    }
}


===== app/Models/Affiliate.php =====
<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $user_id
 * @property string $referral_code
 * @property string $bank_name
 * @property string $bank_account_number
 * @property string $bank_account_name
 * @property string $status
 * @property string|null $rejection_reason
 * @property bool $duplicate_account_flag
 * @property int|null $verified_by
 * @property CarbonInterface|null $verified_at
 */
class Affiliate extends Model
{
    protected $fillable = [
        'user_id',
        'referral_code',
        'bank_name',
        'bank_account_number',
        'bank_account_name',
        'status',
        'rejection_reason',
        'duplicate_account_flag',
        'verified_by',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'duplicate_account_flag' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * @return HasMany<AffiliateCommission, $this>
     */
    public function commissions(): HasMany
    {
        return $this->hasMany(AffiliateCommission::class);
    }
}


===== resources/views/reports/verify.blade.php =====
<x-layouts::public :title="__('Verifikasi Rapor QR')">
    <div class="mx-auto max-w-xl space-y-6">
        <div class="flex items-start justify-between gap-4">
            <div class="space-y-1">
                <flux:heading size="xl">{{ __('Verifikasi Rapor Resmi') }}</flux:heading>
                <flux:text class="text-zinc-600 dark:text-zinc-400">
                    {{ __('Halaman validasi keaslian dokumen rapor belajar Aqila Persada.') }}
                </flux:text>
            </div>
            <flux:badge color="green" size="lg">
                {{ __('Valid') }}
            </flux:badge>
        </div>

        <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-900">
            <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Nama Siswa') }}</dt>
                    <dd class="mt-1 font-semibold">{{ $studentName }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Jenjang') }}</dt>
                    <dd class="mt-1 font-medium">{{ $gradeLevel }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Tanggal Terbit') }}</dt>
                    <dd class="mt-1 font-medium">{{ $issuedAt->format('d M Y, H:i') }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Status Pesanan') }}</dt>
                    <dd class="mt-1 font-medium capitalize">{{ str_replace('_', ' ', $orderStatus) }}</dd>
                </div>
            </dl>
        </div>

        <flux:text class="text-xs text-zinc-500 dark:text-zinc-400">
            {{ __('Demi menjaga privasi, data kontak, alamat rumah, dan koordinat lokasi siswa tidak ditampilkan pada halaman verifikasi publik ini.') }}
        </flux:text>
    </div>
</x-layouts::public>


===== D:\aqila-persada\app\Enums\InvoiceStatus.php =====
<?php

namespace App\Enums;

enum InvoiceStatus: string
{
    case Pending = 'pending';
    case WaitingVerification = 'waiting_verification';
    case Paid = 'paid';
    case Expired = 'expired';
}


===== D:\aqila-persada\app\Enums\PaymentMethod.php =====
<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Xendit = 'xendit';
    case ManualTransfer = 'manual_transfer';
}


===== D:\aqila-persada\resources\views\pages\student\.gitkeep =====

===== D:\aqila-persada\resources\views\pages\student\⚡affiliate.blade.php =====
<?php

use App\Models\Affiliate;
use App\Models\AffiliateCommission;
use App\Models\User;
use App\Services\StudentOperationsService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Program Afiliator')] #[Layout('layouts::public')] class extends Component
{
    public string $phoneWa = '';

    public string $bankName = '';

    public string $bankAccountNumber = '';

    public string $bankAccountName = '';

    public ?string $successMessage = null;

    public function mount(): void
    {
        $user = Auth::user();
        if ($user instanceof User && filled($user->phone_wa)) {
            $this->phoneWa = (string) $user->phone_wa;
        }

        $affiliate = $this->affiliate;
        if ($affiliate instanceof Affiliate && $affiliate->status === 'rejected') {
            $this->bankName = $affiliate->bank_name;
            $this->bankAccountNumber = $affiliate->bank_account_number;
            $this->bankAccountName = $affiliate->bank_account_name;
        }
    }

    #[Computed]
    public function affiliate(): ?Affiliate
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return null;
        }

        return Affiliate::query()->where('user_id', $user->id)->first();
    }

    /**
     * @return Collection<int, AffiliateCommission>
     */
    #[Computed]
    public function commissions(): Collection
    {
        $affiliate = $this->affiliate;
        if (! $affiliate instanceof Affiliate) {
            return new Collection;
        }

        return AffiliateCommission::query()
            ->with('order')
            ->where('affiliate_id', $affiliate->id)
            ->latest('id')
            ->get();
    }

    /**
     * @return array{pending: float, eligible: float, paid: float}
     */
    #[Computed]
    public function commissionTotals(): array
    {
        $commissions = $this->commissions;

        return [
            'pending' => round((float) $commissions->where('status', 'pending')->sum('commission_amount'), 2),
            'eligible' => round((float) $commissions->where('status', 'eligible')->sum('commission_amount'), 2),
            'paid' => round((float) $commissions->where('status', 'paid')->sum('commission_amount'), 2),
        ];
    }

    public function submit(StudentOperationsService $service): void
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return;
        }

        $this->resetErrorBag();
        $this->successMessage = null;

        try {
            $service->applyAffiliate($user, [
                'phone_wa' => $this->phoneWa,
                'bank_name' => $this->bankName,
                'bank_account_number' => $this->bankAccountNumber,
                'bank_account_name' => $this->bankAccountName,
            ]);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $key => $messages) {
                foreach ($messages as $message) {
                    $this->addError($key, $message);
                }
            }

            return;
        }

        $this->successMessage = 'Pendaftaran afiliator berhasil dikirim dan sedang menunggu pemeriksaan Admin Pusat.';
        unset($this->affiliate, $this->commissions, $this->commissionTotals);
    }
};
?>

<div class="space-y-6">
    <div class="space-y-1">
        <flux:heading size="xl">{{ __('Program Afiliator') }}</flux:heading>
        <flux:text class="text-zinc-600 dark:text-zinc-400">
            {{ __('Bagikan kode referral Anda dan pantau riwayat komisi dari pesanan yang sudah lunas.') }}
        </flux:text>
    </div>

    <x-student-nav />

    @if ($successMessage !== null)
        <flux:callout variant="success" icon="check-circle">
            <flux:callout.text>{{ $successMessage }}</flux:callout.text>
        </flux:callout>
    @endif

    @php($aff = $this->affiliate)

    @if ($aff !== null && $aff->status === 'pending')
        <flux:callout variant="warning" icon="clock">
            <flux:callout.heading>{{ __('Menunggu Pemeriksaan Admin Pusat') }}</flux:callout.heading>
            <flux:callout.text>
                {{ __('Pengajuan afiliator Anda dengan rekening :bank (:number a.n. :name) sedang diperiksa.', ['bank' => $aff->bank_name, 'number' => $aff->bank_account_number, 'name' => $aff->bank_account_name]) }}
            </flux:callout.text>
        </flux:callout>
    @elseif ($aff !== null && $aff->status === 'blocked')
        <flux:callout variant="danger" icon="no-symbol">
            <flux:callout.heading>{{ __('Akun Afiliator Diblokir') }}</flux:callout.heading>
            <flux:callout.text>
                {{ __('Hubungi Admin Pusat untuk informasi lebih lanjut.') }}
            </flux:callout.text>
        </flux:callout>
    @elseif ($aff !== null && $aff->status === 'approved')
        <div class="rounded-xl border border-zinc-200 bg-white p-6 space-y-3 dark:border-zinc-800 dark:bg-zinc-900">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <flux:heading size="lg">{{ __('Kode Referral Anda') }}</flux:heading>
                <flux:badge color="green">{{ __('Disetujui') }}</flux:badge>
            </div>
            <div class="text-2xl font-bold tracking-wider">{{ $aff->referral_code }}</div>
            <div class="text-sm text-zinc-600 dark:text-zinc-400">
                {{ __('Tautan pemesanan: ') }}
                <a href="{{ route('booking.create', ['ref' => $aff->referral_code]) }}" class="font-medium text-amber-700 hover:underline dark:text-amber-400">
                    {{ route('booking.create', ['ref' => $aff->referral_code]) }}
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
                <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Komisi Pending') }}</div>
                <div class="mt-1 text-xl font-semibold tabular-nums">Rp {{ number_format($this->commissionTotals['pending'], 0, ',', '.') }}</div>
            </div>
            <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
                <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Komisi Siap Cair (Eligible)') }}</div>
                <div class="mt-1 text-xl font-semibold tabular-nums text-amber-700 dark:text-amber-400">Rp {{ number_format($this->commissionTotals['eligible'], 0, ',', '.') }}</div>
            </div>
            <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
                <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Komisi Dibayar') }}</div>
                <div class="mt-1 text-xl font-semibold tabular-nums text-emerald-700 dark:text-emerald-400">Rp {{ number_format($this->commissionTotals['paid'], 0, ',', '.') }}</div>
            </div>
        </div>

        <section class="rounded-xl border border-zinc-200 bg-white p-5 space-y-3 dark:border-zinc-800 dark:bg-zinc-900">
            <flux:heading size="lg">{{ __('Riwayat Komisi') }}</flux:heading>

            @if ($this->commissions->isEmpty())
                <flux:text class="text-sm text-zinc-500 dark:text-zinc-400">
                    {{ __('Belum ada komisi yang tercatat.') }}
                </flux:text>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-zinc-200 text-xs text-zinc-500 dark:border-zinc-800 dark:text-zinc-400">
                            <tr>
                                <th class="py-2 pe-4">{{ __('Pesanan') }}</th>
                                <th class="py-2 pe-4">{{ __('Dasar Hitung') }}</th>
                                <th class="py-2 pe-4">{{ __('Komisi') }}</th>
                                <th class="py-2">{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                            @foreach ($this->commissions as $commission)
                                <tr wire:key="student-commission-{{ $commission->id }}">
                                    <td class="py-2.5 pe-4 font-medium">{{ $commission->order?->order_code ?? '-' }}</td>
                                    <td class="py-2.5 pe-4 tabular-nums">Rp {{ number_format((float) $commission->base_net_profit, 0, ',', '.') }}</td>
                                    <td class="py-2.5 pe-4 font-semibold tabular-nums">Rp {{ number_format((float) $commission->commission_amount, 0, ',', '.') }}</td>
                                    <td class="py-2.5">
                                        <flux:badge size="sm" :color="match ($commission->status) {
                                            'paid' => 'green',
                                            'eligible' => 'amber',
                                            'cancelled' => 'red',
                                            default => 'zinc',
                                        }">
                                            {{ ucfirst($commission->status) }}
                                        </flux:badge>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @else
        @if ($aff !== null && $aff->status === 'rejected')
            <flux:callout variant="danger" icon="x-circle">
                <flux:callout.heading>{{ __('Pengajuan Sebelumnya Ditolak') }}</flux:callout.heading>
                <flux:callout.text>
                    {{ $aff->rejection_reason ?: __('Silakan perbarui data rekening Anda dan ajukan ulang.') }}
                </flux:callout.text>
            </flux:callout>
        @endif

        <section class="max-w-xl rounded-xl border border-zinc-200 bg-white p-6 space-y-4 dark:border-zinc-800 dark:bg-zinc-900">
            <flux:heading size="lg">
                {{ $aff !== null && $aff->status === 'rejected' ? __('Ajukan Ulang Afiliator') : __('Formulir Pendaftaran Afiliator') }}
            </flux:heading>

            <form wire:submit="submit" class="space-y-4">
                <div>
                    <flux:input wire:model="phoneWa" type="tel" label="{{ __('Nomor WhatsApp (Opsional)') }}" name="phone_wa" placeholder="081234567890" />
                    @error('phone_wa') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <flux:input wire:model="bankName" label="{{ __('Nama Bank') }}" name="bank_name" placeholder="{{ __('Contoh: BCA / Mandiri / BRI') }}" />
                    @error('bank_name') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <flux:input wire:model="bankAccountNumber" label="{{ __('Nomor Rekening') }}" name="bank_account_number" placeholder="1234567890" />
                    @error('bank_account_number') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <flux:input wire:model="bankAccountName" label="{{ __('Nama Pemilik Rekening') }}" name="bank_account_name" />
                    @error('bank_account_name') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>

                @error('affiliate')
                    <p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror

                <flux:button type="submit" variant="primary" wire:loading.attr="disabled">
                    {{ $aff !== null && $aff->status === 'rejected' ? __('Kirim Pengajuan Ulang') : __('Daftar Afiliator') }}
                </flux:button>
            </form>
        </section>
    @endif
</div>


===== D:\aqila-persada\resources\views\pages\student\⚡complaints.blade.php =====
<?php

use App\Models\ClassSession;
use App\Models\Complaint;
use App\Models\Order;
use App\Models\User;
use App\Services\StudentOperationsService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Keluhan & Bantuan')] #[Layout('layouts::public')] class extends Component
{
    public ?int $orderId = null;

    public ?int $classSessionId = null;

    public string $subject = '';

    public string $description = '';

    public ?string $successMessage = null;

    public function mount(): void
    {
        $firstOrder = $this->orders->first();
        $this->orderId = $firstOrder instanceof Order ? $firstOrder->id : null;
    }

    public function updatedOrderId(): void
    {
        $this->classSessionId = null;
    }

    /**
     * @return Collection<int, Order>
     */
    #[Computed]
    public function orders(): Collection
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return new Collection;
        }

        return Order::query()
            ->with('package')
            ->where('student_id', $user->id)
            ->latest('id')
            ->get();
    }

    /**
     * @return Collection<int, ClassSession>
     */
    #[Computed]
    public function orderSessions(): Collection
    {
        if ($this->orderId === null) {
            return new Collection;
        }

        return ClassSession::query()
            ->where('order_id', $this->orderId)
            ->orderBy('session_number')
            ->get();
    }

    /**
     * @return Collection<int, Complaint>
     */
    #[Computed]
    public function complaints(): Collection
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return new Collection;
        }

        return Complaint::query()
            ->with(['order.package', 'classSession'])
            ->where('user_id', $user->id)
            ->latest('id')
            ->get();
    }

    public function submit(StudentOperationsService $service): void
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return;
        }

        $this->resetErrorBag();
        $this->successMessage = null;

        $order = $this->orderId !== null ? Order::query()->find($this->orderId) : null;
        if (! $order instanceof Order) {
            $this->addError('orderId', 'Pilih pesanan terlebih dahulu.');

            return;
        }

        $session = $this->classSessionId !== null ? ClassSession::query()->find($this->classSessionId) : null;

        try {
            $service->submitComplaint($user, $order, $session, $this->subject, $this->description);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $key => $messages) {
                foreach ($messages as $message) {
                    $this->addError($key, $message);
                }
            }

            return;
        }

        $this->subject = '';
        $this->description = '';
        $this->classSessionId = null;
        $this->successMessage = 'Keluhan berhasil dikirim dan akan ditinjau oleh Admin Pusat.';
        unset($this->complaints);
    }

    public function resolutionLabel(?string $action): string
    {
        return match ($action) {
            'reschedule' => 'Penjadwalan Ulang',
            'manual_admin_support' => 'Bantuan Manual Admin Pusat',
            'dismissed' => 'Ditutup / Selesai',
            default => '-',
        };
    }
};
?>

<div class="space-y-6">
    <div class="space-y-1">
        <flux:heading size="xl">{{ __('Keluhan & Bantuan Sesi') }}</flux:heading>
        <flux:text class="text-zinc-600 dark:text-zinc-400">
            {{ __('Laporkan kendala jadwal, kehadiran, atau pengajaran. Tindak lanjut ditangani Admin Pusat melalui penjadwalan ulang atau bantuan manual.') }}
        </flux:text>
    </div>

    <x-student-nav />

    @if ($successMessage !== null)
        <flux:callout variant="success" icon="check-circle">
            <flux:callout.text>{{ $successMessage }}</flux:callout.text>
        </flux:callout>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <section class="rounded-xl border border-zinc-200 bg-white p-5 space-y-4 dark:border-zinc-800 dark:bg-zinc-900">
            <flux:heading size="lg">{{ __('Kirim Keluhan Baru') }}</flux:heading>

            @if ($this->orders->isEmpty())
                <flux:text class="text-sm text-zinc-500 dark:text-zinc-400">
                    {{ __('Anda belum memiliki pesanan untuk dilaporkan.') }}
                </flux:text>
            @else
                <form wire:submit="submit" class="space-y-4">
                    <div>
                        <flux:select wire:model.live="orderId" label="{{ __('Pilih Pesanan') }}" name="order_id">
                            <option value="">{{ __('Pilih pesanan...') }}</option>
                            @foreach ($this->orders as $order)
                                <option value="{{ $order->id }}" wire:key="comp-order-{{ $order->id }}">
                                    {{ $order->order_code }} - {{ $order->package?->name ?? 'Paket' }}
                                </option>
                            @endforeach
                        </flux:select>
                        @error('order_id') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                        @error('orderId') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <flux:select wire:model="classSessionId" label="{{ __('Sesi Terkait (Opsional)') }}" name="class_session_id">
                            <option value="">{{ __('Tidak spesifik sesi') }}</option>
                            @foreach ($this->orderSessions as $session)
                                <option value="{{ $session->id }}" wire:key="comp-session-{{ $session->id }}">
                                    {{ __('Sesi #:num - :date', ['num' => $session->session_number, 'date' => $session->scheduled_at->format('d M Y, H:i')]) }}
                                </option>
                            @endforeach
                        </flux:select>
                        @error('class_session_id') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <flux:input wire:model="subject" label="{{ __('Judul Keluhan') }}" name="subject" placeholder="{{ __('Ringkasan kendala...') }}" />
                        @error('subject') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <flux:textarea wire:model="description" rows="4" label="{{ __('Deskripsi Lengkap') }}" name="description" />
                        @error('description') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled">
                        {{ __('Kirim Keluhan') }}
                    </flux:button>
                </form>
            @endif
        </section>

        <section class="rounded-xl border border-zinc-200 bg-white p-5 space-y-4 dark:border-zinc-800 dark:bg-zinc-900">
            <flux:heading size="lg">{{ __('Riwayat Keluhan') }}</flux:heading>

            @if ($this->complaints->isEmpty())
                <flux:text class="text-sm text-zinc-500 dark:text-zinc-400">
                    {{ __('Belum ada keluhan yang dikirim.') }}
                </flux:text>
            @else
                <div class="space-y-3">
                    @foreach ($this->complaints as $complaint)
                        <div
                            wire:key="student-complaint-{{ $complaint->id }}"
                            class="rounded-lg border border-zinc-200 p-4 space-y-2 dark:border-zinc-800"
                        >
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <span class="font-semibold text-sm">{{ $complaint->subject }}</span>
                                <flux:badge size="sm" :color="match ($complaint->status) {
                                    'resolved' => 'green',
                                    'reviewing' => 'blue',
                                    default => 'amber',
                                }">
                                    {{ ucfirst($complaint->status) }}
                                </flux:badge>
                            </div>
                            <p class="text-xs text-zinc-600 dark:text-zinc-400">{{ $complaint->description }}</p>
                            @if ($complaint->resolution_action !== null)
                                <div class="text-xs font-medium text-zinc-800 dark:text-zinc-200">
                                    {{ __('Tindak lanjut: :action', ['action' => $this->resolutionLabel($complaint->resolution_action)]) }}
                                </div>
                            @endif
                            @if (filled($complaint->admin_note))
                                <div class="text-xs text-zinc-600 dark:text-zinc-400">
                                    {{ __('Catatan Admin: :note', ['note' => $complaint->admin_note]) }}
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</div>


===== D:\aqila-persada\resources\views\pages\student\⚡index.blade.php =====
<?php

use App\Enums\InvoiceStatus;
use App\Models\Affiliate;
use App\Models\ClassSession;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Dashboard Siswa')] #[Layout('layouts::public')] class extends Component
{
    #[Computed]
    public function remainingSessions(): int
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return 0;
        }

        return (int) Order::query()
            ->where('student_id', $user->id)
            ->where('status', 'active')
            ->sum('remaining_sessions');
    }

    #[Computed]
    public function nextSession(): ?ClassSession
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return null;
        }

        return ClassSession::query()
            ->with(['order.package', 'mentor.user'])
            ->whereHas('order', fn ($query) => $query
                ->where('student_id', $user->id)
                ->where('status', 'active'))
            ->whereIn('status', ['scheduled', 'rescheduled', 'departing', 'arrived', 'ongoing'])
            ->orderBy('scheduled_at')
            ->first();
    }

    /**
     * @return Collection<int, Invoice>
     */
    #[Computed]
    public function openInvoices(): Collection
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return new Collection;
        }

        return Invoice::query()
            ->with('order.package')
            ->where('student_id', $user->id)
            ->whereIn('status', [
                InvoiceStatus::Pending->value,
                InvoiceStatus::WaitingVerification->value,
            ])
            ->latest('id')
            ->get();
    }

    #[Computed]
    public function hasPaidOrder(): bool
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return false;
        }

        return Order::query()
            ->where('student_id', $user->id)
            ->whereHas('latestInvoice', fn ($query) => $query->where('status', InvoiceStatus::Paid->value))
            ->exists();
    }

    #[Computed]
    public function affiliate(): ?Affiliate
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return null;
        }

        return $user->affiliate;
    }
};
?>

<div class="space-y-6">
    <div class="space-y-1">
        <flux:heading size="xl">{{ __('Dashboard Siswa') }}</flux:heading>
        <flux:text class="text-zinc-600 dark:text-zinc-400">
            {{ __('Ringkasan jadwal belajar, sisa kuota sesi, tagihan, materi, rapor QR, keluhan, dan afiliasi Anda.') }}
        </flux:text>
    </div>

    <x-student-nav />

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
            <div class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Sisa Kuota Sesi Aktif') }}</div>
            <div class="mt-2 text-3xl font-semibold tabular-nums">{{ $this->remainingSessions }}</div>
        </div>

        <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
            <div class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Tagihan Terbuka') }}</div>
            <div class="mt-2 text-3xl font-semibold tabular-nums">{{ $this->openInvoices->count() }}</div>
            <a href="{{ route('student.invoices') }}" wire:navigate class="mt-2 inline-block text-xs font-medium text-amber-700 hover:underline dark:text-amber-400">
                {{ __('Lihat semua tagihan') }}
            </a>
        </div>

        <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
            <div class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Akses Materi & Rapor QR') }}</div>
            <div class="mt-2">
                @if ($this->hasPaidOrder)
                    <flux:badge color="green">{{ __('Terbuka') }}</flux:badge>
                @else
                    <flux:badge color="zinc">{{ __('Terkunci') }}</flux:badge>
                @endif
            </div>
            <a href="{{ route('student.materials') }}" wire:navigate class="mt-2 inline-block text-xs font-medium text-amber-700 hover:underline dark:text-amber-400">
                {{ __('Buka materi & rapor') }}
            </a>
        </div>

        <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
            <div class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Status Afiliator') }}</div>
            <div class="mt-2">
                @php($aff = $this->affiliate)
                @if ($aff === null)
                    <flux:badge color="zinc">{{ __('Belum Daftar') }}</flux:badge>
                @elseif ($aff->status === 'approved')
                    <flux:badge color="green">{{ __('Disetujui') }}</flux:badge>
                @elseif ($aff->status === 'pending')
                    <flux:badge color="amber">{{ __('Menunggu Verifikasi') }}</flux:badge>
                @elseif ($aff->status === 'rejected')
                    <flux:badge color="red">{{ __('Ditolak') }}</flux:badge>
                @else
                    <flux:badge color="red">{{ ucfirst($aff->status) }}</flux:badge>
                @endif
            </div>
            <a href="{{ route('student.affiliate') }}" wire:navigate class="mt-2 inline-block text-xs font-medium text-amber-700 hover:underline dark:text-amber-400">
                {{ __('Kelola afiliasi') }}
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <section class="rounded-xl border border-zinc-200 bg-white p-5 space-y-3 dark:border-zinc-800 dark:bg-zinc-900">
            <div class="flex items-center justify-between gap-2">
                <flux:heading size="lg">{{ __('Sesi Terdekat') }}</flux:heading>
                <a href="{{ route('student.sessions') }}" wire:navigate class="text-sm font-medium text-amber-700 hover:underline dark:text-amber-400">
                    {{ __('Kelola jadwal') }}
                </a>
            </div>

            @if ($this->nextSession !== null)
                <div class="rounded-lg border border-zinc-200 p-4 space-y-1 dark:border-zinc-800">
                    <div class="font-semibold">
                        {{ $this->nextSession->order?->package?->name ?? __('Paket Belajar') }}
                        ({{ __('Sesi #:num', ['num' => $this->nextSession->session_number]) }})
                    </div>
                    <div class="text-sm text-zinc-600 dark:text-zinc-400">
                        {{ $this->nextSession->scheduled_at->format('d M Y, H:i') }}
                    </div>
                    <div class="text-xs text-zinc-500 dark:text-zinc-400">
                        {{ __('Status: :status', ['status' => ucfirst($this->nextSession->status)]) }}
                    </div>
                </div>
            @else
                <flux:text class="text-sm text-zinc-500 dark:text-zinc-400">
                    {{ __('Belum ada jadwal sesi aktif terdekat.') }}
                </flux:text>
            @endif
        </section>

        <section class="rounded-xl border border-zinc-200 bg-white p-5 space-y-3 dark:border-zinc-800 dark:bg-zinc-900">
            <div class="flex items-center justify-between gap-2">
                <flux:heading size="lg">{{ __('Tagihan Perlu Dibayar') }}</flux:heading>
                <a href="{{ route('student.invoices') }}" wire:navigate class="text-sm font-medium text-amber-700 hover:underline dark:text-amber-400">
                    {{ __('Semua tagihan') }}
                </a>
            </div>

            @if ($this->openInvoices->isNotEmpty())
                <div class="space-y-2">
                    @foreach ($this->openInvoices as $openInvoice)
                        <div
                            wire:key="dash-invoice-{{ $openInvoice->id }}"
                            class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-zinc-200 p-3 dark:border-zinc-800"
                        >
                            <div>
                                <div class="font-medium text-sm">{{ $openInvoice->invoice_number }}</div>
                                <div class="text-xs text-zinc-500 dark:text-zinc-400 tabular-nums">
                                    Rp {{ number_format((float) $openInvoice->amount, 0, ',', '.') }}
                                </div>
                            </div>
                            <flux:button :href="route('payment.show', $openInvoice)" size="sm" variant="primary" wire:navigate>
                                {{ __('Bayar / Lihat') }}
                            </flux:button>
                        </div>
                    @endforeach
                </div>
            @else
                <flux:text class="text-sm text-zinc-500 dark:text-zinc-400">
                    {{ __('Tidak ada tagihan yang menunggu pembayaran saat ini.') }}
                </flux:text>
            @endif
        </section>
    </div>
</div>


===== D:\aqila-persada\resources\views\pages\student\⚡invoices.blade.php =====
<?php

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Tagihan Saya')] #[Layout('layouts::public')] class extends Component
{
    /**
     * @return Collection<int, Invoice>
     */
    #[Computed]
    public function invoices(): Collection
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return new Collection;
        }

        return Invoice::query()
            ->with('order.package')
            ->where('student_id', $user->id)
            ->latest('id')
            ->get();
    }

    public function statusLabel(InvoiceStatus $status): string
    {
        return match ($status) {
            InvoiceStatus::Pending => 'Menunggu Pembayaran',
            InvoiceStatus::WaitingVerification => 'Menunggu Verifikasi',
            InvoiceStatus::Paid => 'Lunas',
            InvoiceStatus::Expired => 'Kedaluwarsa',
        };
    }

    public function statusColor(InvoiceStatus $status): string
    {
        return match ($status) {
            InvoiceStatus::Pending => 'amber',
            InvoiceStatus::WaitingVerification => 'blue',
            InvoiceStatus::Paid => 'green',
            InvoiceStatus::Expired => 'red',
        };
    }
};
?>

<div class="space-y-6">
    <div class="space-y-1">
        <flux:heading size="xl">{{ __('Tagihan Saya') }}</flux:heading>
        <flux:text class="text-zinc-600 dark:text-zinc-400">
            {{ __('Daftar seluruh tagihan pemesanan kelas Anda beserta status dan batas pembayarannya.') }}
        </flux:text>
    </div>

    <x-student-nav />

    @if ($this->invoices->isEmpty())
        <div class="rounded-xl border border-zinc-200 bg-white p-8 text-center space-y-3 dark:border-zinc-800 dark:bg-zinc-900">
            <flux:heading size="lg">{{ __('Belum ada tagihan') }}</flux:heading>
            <flux:button :href="route('booking.create')" variant="primary" wire:navigate>
                {{ __('Pesan Kelas Sekarang') }}
            </flux:button>
        </div>
    @else
        <div class="space-y-3">
            @foreach ($this->invoices as $invoice)
                <div
                    wire:key="student-invoice-{{ $invoice->id }}"
                    class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900"
                >
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-semibold">{{ $invoice->invoice_number }}</span>
                            <flux:badge size="sm" :color="$this->statusColor($invoice->status)">
                                {{ $this->statusLabel($invoice->status) }}
                            </flux:badge>
                        </div>
                        <div class="text-sm text-zinc-600 dark:text-zinc-400">
                            {{ $invoice->order?->package?->name ?? __('Paket Belajar') }}
                            &bull; {{ $invoice->order?->order_code ?? '-' }}
                        </div>
                        <div class="text-xs text-zinc-500 dark:text-zinc-400">
                            @if ($invoice->deadline_paused_at !== null)
                                {{ __('Batas waktu ditahan (menunggu verifikasi Admin Pusat)') }}
                            @else
                                {{ __('Batas bayar: :date', ['date' => $invoice->payment_deadline_at->format('d M Y, H:i')]) }}
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center gap-4">
                        <div class="text-lg font-semibold tabular-nums">
                            Rp {{ number_format((float) $invoice->amount, 0, ',', '.') }}
                        </div>
                        <flux:button :href="route('payment.show', $invoice)" variant="primary" size="sm" wire:navigate>
                            {{ __('Bayar / Lihat Tagihan') }}
                        </flux:button>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>


===== D:\aqila-persada\resources\views\pages\student\⚡materials.blade.php =====
<?php

use App\Enums\InvoiceStatus;
use App\Models\Material;
use App\Models\Order;
use App\Models\StudentReport;
use App\Models\User;
use App\Services\ReportQrService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Materi & Rapor QR')] #[Layout('layouts::public')] class extends Component
{
    /**
     * @return Collection<int, Order>
     */
    #[Computed]
    public function paidOrders(): Collection
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return new Collection;
        }

        return Order::query()
            ->where('student_id', $user->id)
            ->whereHas('latestInvoice', fn ($query) => $query->where('status', InvoiceStatus::Paid->value))
            ->get();
    }

    /**
     * @return Collection<int, Material>
     */
    #[Computed]
    public function materials(): Collection
    {
        $paidOrders = $this->paidOrders;
        if ($paidOrders->isEmpty()) {
            return new Collection;
        }

        $packageIds = $paidOrders->pluck('package_id')->unique()->values()->all();
        $gradeLevels = $paidOrders->pluck('grade_level')->unique()->values()->all();

        return Material::query()
            ->with('package')
            ->where('is_published', true)
            ->where(function ($query) use ($packageIds, $gradeLevels): void {
                $query->whereIn('package_id', $packageIds)
                    ->orWhere(function ($subQuery) use ($gradeLevels): void {
                        $subQuery->whereNull('package_id')
                            ->whereIn('grade_level', $gradeLevels);
                    });
            })
            ->orderBy('grade_level')
            ->orderBy('title')
            ->get();
    }

    /**
     * @return Collection<int, StudentReport>
     */
    #[Computed]
    public function reports(): Collection
    {
        $paidOrderIds = $this->paidOrders->pluck('id')->all();
        if ($paidOrderIds === []) {
            return new Collection;
        }

        return StudentReport::query()
            ->with(['order.package', 'mentor.user'])
            ->whereIn('order_id', $paidOrderIds)
            ->latest('issued_at')
            ->get();
    }

    public function qrSvg(StudentReport $report): string
    {
        return app(ReportQrService::class)->svg($report, 160);
    }
};
?>

<div class="space-y-6">
    <div class="space-y-1">
        <flux:heading size="xl">{{ __('Materi & Rapor QR') }}</flux:heading>
        <flux:text class="text-zinc-600 dark:text-zinc-400">
            {{ __('Akses materi belajar dan rapor QR resmi setelah pembayaran tagihan terkonfirmasi lunas.') }}
        </flux:text>
    </div>

    <x-student-nav />

    @if ($this->paidOrders->isEmpty())
        <flux:callout variant="warning" icon="lock-closed">
            <flux:callout.heading>{{ __('Akses Terkunci') }}</flux:callout.heading>
            <flux:callout.text>
                {{ __('Materi belajar dan rapor QR masih terkunci karena Anda belum memiliki pesanan berstatus lunas.') }}
            </flux:callout.text>
        </flux:callout>

        <div class="flex flex-wrap gap-3">
            <flux:button :href="route('student.invoices')" variant="primary" wire:navigate>
                {{ __('Lihat Tagihan Saya') }}
            </flux:button>
            <flux:button :href="route('booking.create')" variant="outline" wire:navigate>
                {{ __('Pesan Kelas') }}
            </flux:button>
        </div>
    @else
        <section class="space-y-3">
            <flux:heading size="lg">{{ __('Materi Belajar') }}</flux:heading>

            @if ($this->materials->isEmpty())
                <flux:text class="text-sm text-zinc-500 dark:text-zinc-400">
                    {{ __('Belum ada materi belajar yang dipublikasikan untuk paket/jenjang Anda.') }}
                </flux:text>
            @else
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    @foreach ($this->materials as $material)
                        <div
                            wire:key="student-material-{{ $material->id }}"
                            class="rounded-xl border border-zinc-200 bg-white p-5 space-y-3 dark:border-zinc-800 dark:bg-zinc-900"
                        >
                            <div class="flex items-start justify-between gap-2">
                                <div class="font-semibold">{{ $material->title }}</div>
                                <flux:badge size="sm" color="zinc">{{ $material->grade_level }}</flux:badge>
                            </div>
                            @if (filled($material->content))
                                <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ $material->content }}</p>
                            @endif
                            @if (filled($material->file_path))
                                <flux:button :href="route('student.materials.download', $material)" size="sm" variant="primary">
                                    {{ __('Unduh File Materi') }}
                                </flux:button>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="space-y-3 border-t border-zinc-200 pt-6 dark:border-zinc-800">
            <flux:heading size="lg">{{ __('Rapor QR Resmi') }}</flux:heading>

            @if ($this->reports->isEmpty())
                <flux:text class="text-sm text-zinc-500 dark:text-zinc-400">
                    {{ __('Belum ada rapor QR yang diterbitkan oleh mentor Anda.') }}
                </flux:text>
            @else
                <div class="space-y-4">
                    @foreach ($this->reports as $report)
                        <div
                            wire:key="student-report-{{ $report->id }}"
                            class="flex flex-col gap-4 rounded-xl border border-zinc-200 bg-white p-5 sm:flex-row sm:items-start dark:border-zinc-800 dark:bg-zinc-900"
                        >
                            <div class="shrink-0 rounded-lg border border-zinc-200 bg-white p-2 dark:border-zinc-700">
                                {!! $this->qrSvg($report) !!}
                            </div>
                            <div class="flex-1 space-y-2">
                                <div class="font-semibold">
                                    {{ $report->order?->package?->name ?? __('Rapor Belajar') }}
                                </div>
                                <div class="text-xs text-zinc-500 dark:text-zinc-400">
                                    {{ __('Diterbitkan: :date', ['date' => $report->issued_at->format('d M Y, H:i')]) }}
                                    &bull; {{ __('Mentor: :name', ['name' => $report->mentor?->user?->name ?? '-']) }}
                                </div>
                                <p class="text-sm text-zinc-700 dark:text-zinc-300">{{ $report->summary }}</p>
                                <div class="flex flex-wrap gap-2 pt-1">
                                    <flux:button :href="route('student.reports.qr', $report)" size="sm" variant="primary">
                                        {{ __('Unduh QR SVG') }}
                                    </flux:button>
                                    <flux:button :href="route('reports.verify', $report->qr_token)" target="_blank" rel="noopener noreferrer" size="sm" variant="outline">
                                        {{ __('Buka Verifikasi Publik') }}
                                    </flux:button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    @endif
</div>


===== D:\aqila-persada\resources\views\pages\student\⚡sessions.blade.php =====
<?php

use App\Models\ClassSession;
use App\Models\User;
use App\Services\StudentOperationsService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Jadwal & Sesi')] #[Layout('layouts::public')] class extends Component
{
    public ?int $activeSessionId = null;

    public string $activeAction = '';

    public string $newScheduledAt = '';

    public string $actionNote = '';

    public ?string $feedbackMessage = null;

    public ?string $feedbackError = null;

    /**
     * @return Collection<int, ClassSession>
     */
    #[Computed]
    public function sessions(): Collection
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return new Collection;
        }

        return ClassSession::query()
            ->with(['order.package', 'order.latestInvoice', 'mentor.user'])
            ->whereHas('order', fn ($query) => $query->where('student_id', $user->id))
            ->orderBy('scheduled_at')
            ->get();
    }

    public function openAction(int $sessionId, string $action): void
    {
        if (! in_array($action, ['reschedule', 'cancel', 'change_mentor'], true)) {
            return;
        }

        $this->resetErrorBag();
        $this->feedbackMessage = null;
        $this->feedbackError = null;
        $this->activeSessionId = $sessionId;
        $this->activeAction = $action;
        $this->actionNote = '';

        if ($action === 'reschedule') {
            $session = ClassSession::query()->find($sessionId);
            $this->newScheduledAt = $session instanceof ClassSession
                ? $session->scheduled_at->addDay()->format('Y-m-d\TH:i')
                : now()->addDays(2)->format('Y-m-d\TH:i');
        } else {
            $this->newScheduledAt = '';
        }
    }

    public function closeAction(): void
    {
        $this->activeSessionId = null;
        $this->activeAction = '';
        $this->newScheduledAt = '';
        $this->actionNote = '';
        $this->resetErrorBag();
    }

    public function submitAction(StudentOperationsService $service): void
    {
        $user = Auth::user();
        if (! $user instanceof User || $this->activeSessionId === null) {
            return;
        }

        $this->resetErrorBag();
        $this->feedbackMessage = null;
        $this->feedbackError = null;

        $session = ClassSession::query()->find($this->activeSessionId);
        if (! $session instanceof ClassSession) {
            $this->feedbackError = 'Sesi tidak ditemukan.';

            return;
        }

        try {
            if ($this->activeAction === 'reschedule') {
                if (trim($this->newScheduledAt) === '') {
                    throw ValidationException::withMessages([
                        'scheduled_at' => 'Jadwal baru wajib dipilih.',
                    ]);
                }

                $service->rescheduleSession(
                    $user,
                    $session,
                    CarbonImmutable::parse($this->newScheduledAt),
                    $this->actionNote,
                );
                $this->feedbackMessage = 'Jadwal sesi berhasil diperbarui. Status direset agar mentor mengonfirmasi ulang.';
            } elseif ($this->activeAction === 'cancel') {
                $service->cancelSession($user, $session, $this->actionNote);
                $this->feedbackMessage = 'Sesi dibatalkan. Penjadwalan ulang atau bantuan darurat ditangani Admin Pusat (tanpa uang kembali di dalam sistem).';
            } elseif ($this->activeAction === 'change_mentor') {
                $service->requestMentorChange($user, $session, $this->actionNote);
                $this->feedbackMessage = 'Permintaan ganti mentor telah dikirim ke Admin Pusat untuk ditinjau.';
            }
        } catch (ValidationException $exception) {
            $this->feedbackError = collect($exception->errors())->flatten()->implode(' ');

            return;
        }

        $this->closeAction();
        unset($this->sessions);
    }
};
?>

<div class="space-y-6">
    <div class="space-y-1">
        <flux:heading size="xl">{{ __('Jadwal & Sesi Belajar') }}</flux:heading>
        <flux:text class="text-zinc-600 dark:text-zinc-400">
            {{ __('Kelola jadwal sesi, ubah waktu belajar, batalkan sesi, atau ajukan pergantian mentor ke Admin Pusat.') }}
        </flux:text>
    </div>

    <x-student-nav />

    @if ($feedbackMessage !== null)
        <flux:callout variant="success" icon="check-circle">
            <flux:callout.text>{{ $feedbackMessage }}</flux:callout.text>
        </flux:callout>
    @endif

    @if ($feedbackError !== null)
        <flux:callout variant="danger" icon="exclamation-triangle">
            <flux:callout.text>{{ $feedbackError }}</flux:callout.text>
        </flux:callout>
    @endif

    @if ($this->sessions->isEmpty())
        <div class="rounded-xl border border-zinc-200 bg-white p-8 text-center space-y-3 dark:border-zinc-800 dark:bg-zinc-900">
            <flux:heading size="lg">{{ __('Belum ada sesi terjadwal') }}</flux:heading>
            <flux:text class="text-sm text-zinc-500 dark:text-zinc-400">
                {{ __('Pesan paket belajar terlebih dahulu untuk melihat daftar sesi Anda.') }}
            </flux:text>
            <flux:button :href="route('booking.create')" variant="primary" wire:navigate>
                {{ __('Pesan Kelas') }}
            </flux:button>
        </div>
    @else
        <div class="space-y-3">
            @foreach ($this->sessions as $session)
                <div
                    wire:key="student-session-{{ $session->id }}"
                    class="rounded-xl border border-zinc-200 bg-white p-5 space-y-4 dark:border-zinc-800 dark:bg-zinc-900"
                >
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="space-y-1">
                            <div class="font-semibold text-zinc-900 dark:text-zinc-100">
                                {{ $session->order?->package?->name ?? __('Paket Belajar') }}
                                - {{ __('Sesi #:num', ['num' => $session->session_number]) }}
                            </div>
                            <div class="text-sm text-zinc-600 dark:text-zinc-400">
                                {{ $session->scheduled_at->format('d M Y, H:i') }}
                                &bull; {{ ucfirst($session->order?->class_type ?? '-') }}
                                @if ($session->mentor?->user)
                                    &bull; {{ __('Mentor: :name', ['name' => $session->mentor->user->name]) }}
                                @endif
                            </div>
                            @if (filled($session->attendance_note))
                                <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $session->attendance_note }}</p>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <flux:badge size="sm" :color="match ($session->status) {
                                'completed' => 'green',
                                'cancelled' => 'red',
                                'rescheduled' => 'amber',
                                'departing', 'arrived', 'ongoing' => 'blue',
                                default => 'zinc',
                            }">
                                {{ ucfirst($session->status) }}
                            </flux:badge>
                            <flux:badge size="sm" color="zinc">
                                {{ __('Mentor: :resp', ['resp' => ucfirst($session->mentor_response)]) }}
                            </flux:badge>
                        </div>
                    </div>

                    @if (in_array($session->status, ['scheduled', 'rescheduled'], true))
                        <div class="flex flex-wrap gap-2 border-t border-zinc-200 pt-3 dark:border-zinc-800">
                            <flux:button size="sm" variant="outline" wire:click="openAction({{ $session->id }}, 'reschedule')">
                                {{ __('Ubah Jadwal') }}
                            </flux:button>
                            <flux:button size="sm" variant="outline" wire:click="openAction({{ $session->id }}, 'change_mentor')">
                                {{ __('Ajukan Ganti Mentor') }}
                            </flux:button>
                            <flux:button size="sm" variant="ghost" wire:click="openAction({{ $session->id }}, 'cancel')">
                                {{ __('Batalkan Sesi') }}
                            </flux:button>
                        </div>
                    @endif

                    @if ($activeSessionId === $session->id)
                        <form wire:submit="submitAction" class="space-y-3 rounded-lg border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-800/50">
                            <div class="font-medium text-sm">
                                @if ($activeAction === 'reschedule')
                                    {{ __('Ubah Jadwal Sesi') }}
                                @elseif ($activeAction === 'cancel')
                                    {{ __('Batalkan Sesi (Tanpa Uang Kembali)') }}
                                @else
                                    {{ __('Ajukan Pergantian Mentor ke Admin Pusat') }}
                                @endif
                            </div>

                            @if ($activeAction === 'reschedule')
                                <flux:input
                                    wire:model="newScheduledAt"
                                    type="datetime-local"
                                    label="{{ __('Jadwal Baru') }}"
                                />
                            @endif

                            <flux:textarea
                                wire:model="actionNote"
                                rows="2"
                                label="{{ $activeAction === 'reschedule' ? __('Catatan (Opsional)') : __('Alasan (Wajib)') }}"
                            />

                            @if ($activeAction === 'cancel')
                                <p class="text-xs text-amber-700 dark:text-amber-400">
                                    {{ __('Catatan: Sistem tidak menyediakan uang kembali. Untuk bantuan darurat atau penjadwalan ulang, Admin Pusat akan menindaklanjuti secara manual.') }}
                                </p>
                            @endif

                            <div class="flex flex-wrap gap-2">
                                <flux:button type="submit" size="sm" variant="primary" wire:loading.attr="disabled">
                                    {{ __('Konfirmasi') }}
                                </flux:button>
                                <flux:button type="button" size="sm" variant="ghost" wire:click="closeAction">
                                    {{ __('Batal') }}
                                </flux:button>
                            </div>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</div>


===== D:\aqila-persada\resources\views\pages\student\⚡tracking.blade.php =====
<?php

use App\Enums\InvoiceStatus;
use App\Models\ClassSession;
use App\Models\SessionTracking;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Lacak Mentor Privat')] #[Layout('layouts::public')] class extends Component
{
    #[Computed]
    public function activeSession(): ?ClassSession
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return null;
        }

        return ClassSession::query()
            ->with(['order.package', 'order.latestInvoice', 'mentor.user'])
            ->whereHas('order', fn ($query) => $query
                ->where('student_id', $user->id)
                ->where('class_type', 'privat')
                ->whereHas('latestInvoice', fn ($inv) => $inv->where('status', InvoiceStatus::Paid->value)))
            ->whereIn('status', ['departing', 'arrived', 'ongoing'])
            ->orderByDesc('departed_at')
            ->orderBy('scheduled_at')
            ->first();
    }

    #[Computed]
    public function latestTracking(): ?SessionTracking
    {
        $session = $this->activeSession;
        if (! $session instanceof ClassSession) {
            return null;
        }

        return SessionTracking::query()
            ->where('class_session_id', $session->id)
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->first();
    }

    public function refreshTracking(): void
    {
        unset($this->activeSession, $this->latestTracking);

        $session = $this->activeSession;
        $tracking = $this->latestTracking;

        if ($session instanceof ClassSession) {
            $this->dispatch(
                'tracking-position-updated',
                mentorLat: $tracking instanceof SessionTracking ? (float) $tracking->lat : null,
                mentorLng: $tracking instanceof SessionTracking ? (float) $tracking->lng : null,
                studentLat: $session->order?->student_lat !== null ? (float) $session->order->student_lat : null,
                studentLng: $session->order?->student_lng !== null ? (float) $session->order->student_lng : null,
            );
        }
    }
};
?>

<div class="space-y-6" wire:poll.10s="refreshTracking">
    @vite('resources/js/tracking-map.js')

    <div class="space-y-1">
        <flux:heading size="xl">{{ __('Lacak Perjalanan Mentor Privat') }}</flux:heading>
        <flux:text class="text-zinc-600 dark:text-zinc-400">
            {{ __('Pantau posisi terbaru mentor untuk sesi Privat yang sudah lunas dan sedang dalam perjalanan.') }}
        </flux:text>
    </div>

    <x-student-nav />

    @if ($this->activeSession === null)
        <div class="rounded-xl border border-zinc-200 bg-white p-8 text-center space-y-2 dark:border-zinc-800 dark:bg-zinc-900">
            <flux:heading size="lg">{{ __('Belum ada sesi Privat yang sedang berangkat') }}</flux:heading>
            <flux:text class="text-sm text-zinc-500 dark:text-zinc-400">
                {{ __('Peta pelacakan akan tampil otomatis saat mentor menekan berangkat menuju lokasi belajar Anda.') }}
            </flux:text>
        </div>
    @else
        @php($session = $this->activeSession)
        @php($tracking = $this->latestTracking)

        <div class="rounded-xl border border-zinc-200 bg-white p-6 space-y-4 dark:border-zinc-800 dark:bg-zinc-900">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <flux:heading size="lg">
                        {{ $session->order?->package?->name ?? __('Kelas Privat') }}
                        ({{ __('Sesi #:num', ['num' => $session->session_number]) }})
                    </flux:heading>
                    <flux:text class="text-sm text-zinc-600 dark:text-zinc-400">
                        {{ __('Mentor: :name', ['name' => $session->mentor?->user?->name ?? '-']) }}
                        &bull; {{ __('Status: :status', ['status' => ucfirst($session->status)]) }}
                    </flux:text>
                </div>
                <flux:badge color="blue">{{ ucfirst($session->status) }}</flux:badge>
            </div>

            <div class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                <div class="rounded-lg border border-zinc-200 p-3 dark:border-zinc-800">
                    <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Koordinat Mentor Terbaru') }}</div>
                    @if ($tracking !== null)
                        <div class="mt-1 font-medium tabular-nums">
                            {{ $tracking->lat }}, {{ $tracking->lng }}
                        </div>
                        <div class="text-xs text-zinc-500 dark:text-zinc-400">
                            {{ __('Diperbarui: :time', ['time' => $tracking->recorded_at->format('d M Y, H:i:s')]) }}
                        </div>
                    @else
                        <div class="mt-1 text-zinc-500 dark:text-zinc-400">{{ __('Menunggu titik lokasi pertama dari mentor...') }}</div>
                    @endif
                </div>

                <div class="rounded-lg border border-zinc-200 p-3 dark:border-zinc-800">
                    <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Titik Tujuan Rumah Anda') }}</div>
                    <div class="mt-1 font-medium tabular-nums">
                        @if ($session->order?->student_lat !== null && $session->order?->student_lng !== null)
                            {{ $session->order->student_lat }}, {{ $session->order->student_lng }}
                        @else
                            -
                        @endif
                    </div>
                </div>
            </div>

            <div
                wire:ignore
                wire:key="tracking-map-wrapper-{{ $session->id }}"
                x-data="studentTrackingMap({
                    mentorLat: @js($tracking?->lat),
                    mentorLng: @js($tracking?->lng),
                    studentLat: @js($session->order?->student_lat),
                    studentLng: @js($session->order?->student_lng),
                })"
                class="space-y-2"
            >
                <div
                    x-ref="mapContainer"
                    class="h-80 w-full overflow-hidden rounded-lg border border-zinc-200 bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-800"
                    role="region"
                    aria-label="{{ __('Peta pelacakan posisi mentor privat') }}"
                ></div>

                <div
                    x-show="mapError"
                    x-cloak
                    class="rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900 dark:border-amber-700 dark:bg-amber-950/50 dark:text-amber-200"
                >
                    {{ __('Peta tidak dapat dimuat di browser ini. Anda tetap dapat memantau koordinat terbaru mentor di atas.') }}
                </div>
            </div>

            <p class="text-xs text-zinc-500 dark:text-zinc-400">
                {{ __('Marker oranye menandakan posisi mentor terbaru; marker gelap menandakan lokasi belajar Anda. Diperbarui otomatis setiap 10 detik.') }}
            </p>
        </div>
    @endif
</div>


===== REF CHECK =====

resources\views\pages\booking\⚡create.blade.php:98:        $refQuery = request()->query('ref');
resources\views\pages\booking\⚡create.blade.php:99:        if ($this->affiliateCode === '' && is_string($refQuery) && 
trim($refQuery) !== '') {
resources\views\pages\booking\⚡create.blade.php:100:            $this->affiliateCode = trim($refQuery);
resources\views\pages\booking\⚡create.blade.php:363:            ->where('referral_code', $code)
resources\views\pages\booking\⚡create.blade.php:755:                                    <flux:callout.heading>{{ 
__('Referensi lokasi belum tersedia') }}</flux:callout.heading>
resources\views\pages\booking\⚡create.blade.php:757:                                        {{ __('Cabang pusat aktif 
atau koordinat mentor belum tersedia di sistem. Peta dan perhitungan jarak tidak dapat dijalankan sebelum referensi 
lokasi ditambahkan.') }}
resources\views\pages\booking\⚡create.blade.php:774:                                        x-ref="mapContainer"
resources\views\pages\booking\⚡create.blade.php:998:                                                href="{{ 
route('payment.show', $openInvoice) }}"



