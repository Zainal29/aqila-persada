<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Models\Affiliate;
use App\Models\Branch;
use App\Models\BranchClass;
use App\Models\ClassSession;
use App\Models\Invoice;
use App\Models\MentorProfile;
use App\Models\Order;
use App\Models\Package;
use App\Models\Setting;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public const DEFAULT_MAX_OPEN_INVOICES = 3;

    public const DEFAULT_PAYMENT_DEADLINE_HOURS = 2;

    public function __construct(
        private readonly DistanceService $distanceService,
        private readonly NotificationTemplateService $notificationTemplateService,
    ) {}

    /**
     * Terbitkan pesanan, jadwal sesi mingguan, dan tagihan di dalam transaksi atomik.
     * Seluruh nominal uang, jarak, dan pajak dihitung ulang di server.
     *
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public function createBooking(User $user, array $input): Invoice
    {
        $validated = $this->validateBaseInput($input);
        $normalizedPhoneWa = self::normalizeIndonesianPhone((string) $validated['phone_wa']);
        $firstSessionAt = CarbonImmutable::parse((string) $validated['scheduled_at']);

        if ($firstSessionAt->lte(now())) {
            throw ValidationException::withMessages([
                'scheduled_at' => 'Jadwal sesi pertama harus di waktu yang akan datang.',
            ]);
        }

        $invoice = DB::transaction(function () use ($user, $validated, $normalizedPhoneWa, $firstSessionAt): Invoice {
            /** @var User $lockedUser */
            $lockedUser = User::query()
                ->lockForUpdate()
                ->findOrFail($user->id);

            if ($lockedUser->isBlocked()) {
                throw ValidationException::withMessages([
                    'user' => 'Akun Anda sedang diblokir dan tidak dapat membuat pesanan baru.',
                ]);
            }

            $settings = $this->loadNumericSettings([
                'max_open_invoices_per_account' => self::DEFAULT_MAX_OPEN_INVOICES,
                'tax_percent' => 0.0,
                'payment_deadline_hours' => self::DEFAULT_PAYMENT_DEADLINE_HOURS,
            ]);

            $maxOpenInvoices = max(1, (int) $settings['max_open_invoices_per_account']);

            $openInvoicesCount = Invoice::query()
                ->where('student_id', $lockedUser->id)
                ->whereIn('status', [
                    InvoiceStatus::Pending->value,
                    InvoiceStatus::WaitingVerification->value,
                ])
                ->count();

            if ($openInvoicesCount >= $maxOpenInvoices) {
                throw ValidationException::withMessages([
                    'invoice_limit' => "Batas tagihan aktif tercapai ({$maxOpenInvoices} tagihan). Selesaikan pembayaran sebelumnya terlebih dahulu.",
                ]);
            }

            $package = Package::query()
                ->whereKey((int) $validated['package_id'])
                ->where('is_active', true)
                ->first();

            if (! $package instanceof Package) {
                throw ValidationException::withMessages([
                    'package_id' => 'Paket belajar tidak ditemukan atau sudah tidak aktif.',
                ]);
            }

            $branchId = null;
            $branchClassId = null;
            $mentorId = null;
            $studentAddress = null;
            $studentLat = null;
            $studentLng = null;
            $distanceKm = null;
            $billableKm = null;
            $distanceFee = 0.0;

            if ($package->class_type === 'reguler') {
                $branchClass = $this->reserveRegularSeat($package, $validated['branch_class_id'] ?? null);
                $branchId = $branchClass->branch_id;
                $branchClassId = $branchClass->id;
            } elseif ($package->class_type === 'privat') {
                $privateData = $this->resolvePrivateDistance($validated);
                $branchId = $privateData['branch_id'];
                $mentorId = $privateData['mentor_id'];
                $studentAddress = $privateData['student_address'];
                $studentLat = $privateData['student_lat'];
                $studentLng = $privateData['student_lng'];
                $distanceKm = $privateData['distance_km'];
                $billableKm = $privateData['billable_km'];
                $distanceFee = $privateData['distance_fee'];
            } else {
                throw ValidationException::withMessages([
                    'package_id' => 'Jenis kelas pada paket ini tidak valid.',
                ]);
            }

            $affiliateId = $this->resolveAffiliateId($lockedUser, $validated['affiliate_code'] ?? null);

            $basePriceSen = (int) round(((float) $package->price) * 100);
            $distanceFeeSen = (int) round($distanceFee * 100);
            $discountAmountSen = 0;
            $subtotalSen = max(0, $basePriceSen + $distanceFeeSen - $discountAmountSen);
            $taxPercent = max(0.0, $settings['tax_percent']);
            $taxAmountSen = (int) round($subtotalSen * ($taxPercent / 100));
            $totalAmountSen = $subtotalSen + $taxAmountSen;

            $sessionCount = max(1, (int) $package->session_count);
            $deadlineHours = max(1, (int) $settings['payment_deadline_hours']);

            $lockedUser->phone_wa = $normalizedPhoneWa;
            $lockedUser->save();

            $order = $this->createOrderWithRetry([
                'student_id' => $lockedUser->id,
                'package_id' => $package->id,
                'branch_id' => $branchId,
                'branch_class_id' => $branchClassId,
                'mentor_id' => $mentorId,
                'affiliate_id' => $affiliateId,
                'class_type' => $package->class_type,
                'grade_level' => $package->grade_level,
                'student_address' => $studentAddress,
                'student_lat' => $studentLat,
                'student_lng' => $studentLng,
                'distance_km' => $distanceKm,
                'billable_km' => $billableKm,
                'base_price' => number_format($basePriceSen / 100, 2, '.', ''),
                'distance_fee' => number_format($distanceFeeSen / 100, 2, '.', ''),
                'discount_amount' => number_format($discountAmountSen / 100, 2, '.', ''),
                'tax_amount' => number_format($taxAmountSen / 100, 2, '.', ''),
                'total_amount' => number_format($totalAmountSen / 100, 2, '.', ''),
                'total_sessions' => $sessionCount,
                'remaining_sessions' => $sessionCount,
                'status' => 'awaiting_payment',
                'is_legacy_data' => false,
            ]);

            for ($sessionNumber = 1; $sessionNumber <= $sessionCount; $sessionNumber++) {
                ClassSession::query()->create([
                    'order_id' => $order->id,
                    'mentor_id' => $mentorId,
                    'branch_class_id' => $branchClassId,
                    'session_number' => $sessionNumber,
                    'scheduled_at' => $firstSessionAt->addWeeks($sessionNumber - 1),
                    'mentor_response' => 'pending',
                    'status' => 'scheduled',
                ]);
            }

            $invoice = $this->createInvoiceWithRetry([
                'order_id' => $order->id,
                'student_id' => $lockedUser->id,
                'amount' => number_format($totalAmountSen / 100, 2, '.', ''),
                'status' => InvoiceStatus::Pending,
                'payment_deadline_at' => now()->addHours($deadlineHours),
            ]);

            return $invoice->load(['order.sessions', 'order.package', 'order.branch', 'order.branchClass', 'order.mentor', 'order.affiliate', 'student']);
        }, 3);

        try {
            $this->notificationTemplateService->sendInvoiceEmail(
                NotificationTemplateService::INVOICE_CREATED_EMAIL,
                $invoice,
            );
        } catch (\Throwable $exception) {
            report($exception);
        }

        return $invoice;
    }

    /**
     * Validasi dan normalisasi nomor WhatsApp Indonesia ke format 628xxxxxxxxx.
     *
     * @throws ValidationException
     */
    public static function normalizeIndonesianPhone(string $phone): string
    {
        $sanitized = preg_replace('/[\s\-\.\(\)]+/', '', trim($phone)) ?? '';

        if (! preg_match('/^(?:\+62|62|0)8[1-9][0-9]{7,11}$/', $sanitized)) {
            throw ValidationException::withMessages([
                'phone_wa' => 'Nomor WhatsApp Indonesia tidak valid. Gunakan format seperti 081234567890 atau +6281234567890.',
            ]);
        }

        if (str_starts_with($sanitized, '+62')) {
            return substr($sanitized, 1);
        }

        if (str_starts_with($sanitized, '0')) {
            return '62'.substr($sanitized, 1);
        }

        return $sanitized;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function validateBaseInput(array $input): array
    {
        $allowedInput = [
            'package_id' => $input['package_id'] ?? null,
            'branch_class_id' => $input['branch_class_id'] ?? null,
            'mentor_id' => $input['mentor_id'] ?? null,
            'affiliate_code' => $input['affiliate_code'] ?? null,
            'phone_wa' => $input['phone_wa'] ?? null,
            'scheduled_at' => $input['scheduled_at'] ?? null,
            'student_address' => $input['student_address'] ?? null,
            'student_lat' => $input['student_lat'] ?? null,
            'student_lng' => $input['student_lng'] ?? null,
        ];

        $validator = Validator::make($allowedInput, [
            'package_id' => ['required', 'integer', 'min:1'],
            'branch_class_id' => ['nullable', 'integer', 'min:1'],
            'mentor_id' => ['nullable', 'integer', 'min:1'],
            'affiliate_code' => ['nullable', 'string', 'max:32'],
            'phone_wa' => ['required', 'string', 'max:30'],
            'scheduled_at' => ['required', 'date'],
            'student_address' => ['nullable', 'string', 'max:1000'],
            'student_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'student_lng' => ['nullable', 'numeric', 'between:-180,180'],
        ], [
            'package_id.required' => 'Pilih paket belajar terlebih dahulu.',
            'phone_wa.required' => 'Nomor WhatsApp wajib diisi.',
            'scheduled_at.required' => 'Jadwal sesi pertama wajib dipilih.',
            'scheduled_at.date' => 'Format jadwal sesi pertama tidak valid.',
        ]);

        return $validator->validate();
    }

    /**
     * @throws ValidationException
     */
    private function reserveRegularSeat(Package $package, mixed $rawBranchClassId): BranchClass
    {
        if (! is_numeric($rawBranchClassId)) {
            throw ValidationException::withMessages([
                'branch_class_id' => 'Pilih jadwal kelas reguler terlebih dahulu.',
            ]);
        }

        $branchClass = BranchClass::query()
            ->lockForUpdate()
            ->find((int) $rawBranchClassId);

        if (! $branchClass instanceof BranchClass || $branchClass->status !== 'approved') {
            throw ValidationException::withMessages([
                'branch_class_id' => 'Kelas reguler tidak ditemukan atau belum disetujui.',
            ]);
        }

        if ($branchClass->package_id !== $package->id) {
            throw ValidationException::withMessages([
                'branch_class_id' => 'Kelas reguler tidak sesuai dengan paket yang dipilih.',
            ]);
        }

        $branch = Branch::query()
            ->whereKey($branchClass->branch_id)
            ->where('status', 'approved')
            ->first();

        if (! $branch instanceof Branch) {
            throw ValidationException::withMessages([
                'branch_class_id' => 'Cabang untuk kelas reguler ini belum aktif.',
            ]);
        }

        if ($branchClass->seats_taken >= $branchClass->seat_capacity) {
            throw ValidationException::withMessages([
                'branch_class_id' => 'Kuota kelas reguler sudah penuh.',
            ]);
        }

        $branchClass->seats_taken += 1;
        $branchClass->save();

        return $branchClass;
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{
     *     branch_id: int|null,
     *     mentor_id: int|null,
     *     student_address: string,
     *     student_lat: string,
     *     student_lng: string,
     *     distance_km: string,
     *     billable_km: int,
     *     distance_fee: float,
     * }
     *
     * @throws ValidationException
     */
    private function resolvePrivateDistance(array $validated): array
    {
        $address = trim((string) ($validated['student_address'] ?? ''));
        $rawLat = $validated['student_lat'] ?? null;
        $rawLng = $validated['student_lng'] ?? null;

        if ($address === '' || ! is_numeric($rawLat) || ! is_numeric($rawLng)) {
            throw ValidationException::withMessages([
                'student_address' => 'Alamat lengkap dan titik lokasi peta wajib diisi untuk kelas Privat.',
            ]);
        }

        $studentLat = (float) $rawLat;
        $studentLng = (float) $rawLng;

        $branchId = null;
        $mentorId = null;
        $originLat = null;
        $originLng = null;
        $maxRadiusKm = null;

        if (isset($validated['mentor_id']) && is_numeric($validated['mentor_id'])) {
            $mentor = MentorProfile::query()
                ->whereKey((int) $validated['mentor_id'])
                ->where('status', 'approved')
                ->whereIn('service_type', ['privat', 'keduanya'])
                ->whereHas('user', fn ($query) => $query->whereNull('blocked_at'))
                ->first();

            if (! $mentor instanceof MentorProfile || $mentor->home_lat === null || $mentor->home_lng === null) {
                throw ValidationException::withMessages([
                    'mentor_id' => 'Koordinat mentor privat yang dipilih belum tersedia atau mentor belum disetujui.',
                ]);
            }

            $mentorId = $mentor->id;
            $originLat = (float) $mentor->home_lat;
            $originLng = (float) $mentor->home_lng;
            $maxRadiusKm = $mentor->service_radius_km;
        } else {
            $centralBranch = Branch::query()
                ->where('is_central', true)
                ->where('status', 'approved')
                ->first();

            if (
                ! $centralBranch instanceof Branch
                || ! is_numeric($centralBranch->lat)
                || ! is_numeric($centralBranch->lng)
            ) {
                throw ValidationException::withMessages([
                    'student_address' => 'Cabang pusat aktif atau koordinatnya belum tersedia sebagai titik asal perhitungan jarak kelas Privat.',
                ]);
            }

            $branchId = $centralBranch->id;
            $originLat = (float) $centralBranch->lat;
            $originLng = (float) $centralBranch->lng;
        }

        $distance = $this->distanceService->calculate($originLat, $originLng, $studentLat, $studentLng);

        if ($maxRadiusKm !== null && $maxRadiusKm > 0 && $distance['distance_km'] > $maxRadiusKm) {
            $formattedDistance = number_format($distance['distance_km'], 2, ',', '.');

            throw ValidationException::withMessages([
                'student_address' => "Lokasi siswa ({$formattedDistance} km) berada di luar radius layanan mentor ({$maxRadiusKm} km).",
            ]);
        }

        return [
            'branch_id' => $branchId,
            'mentor_id' => $mentorId,
            'student_address' => $address,
            'student_lat' => number_format($studentLat, 7, '.', ''),
            'student_lng' => number_format($studentLng, 7, '.', ''),
            'distance_km' => number_format($distance['distance_km'], 2, '.', ''),
            'billable_km' => $distance['billable_km'],
            'distance_fee' => $distance['distance_fee'],
        ];
    }

    /**
     * @throws ValidationException
     */
    private function resolveAffiliateId(User $student, mixed $rawCode): ?int
    {
        $code = Str::upper(trim((string) ($rawCode ?? '')));

        if ($code === '') {
            return null;
        }

        $affiliate = Affiliate::query()
            ->where('referral_code', $code)
            ->first();

        if (! $affiliate instanceof Affiliate || $affiliate->status !== 'approved') {
            throw ValidationException::withMessages([
                'affiliate_code' => 'Kode afiliator tidak valid atau belum disetujui.',
            ]);
        }

        if ($affiliate->user_id === $student->id) {
            throw ValidationException::withMessages([
                'affiliate_code' => 'Tidak dapat menggunakan kode afiliator milik sendiri.',
            ]);
        }

        return $affiliate->id;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createOrderWithRetry(array $attributes): Order
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            try {
                return Order::query()->create([
                    ...$attributes,
                    'order_code' => $this->generateUniqueOrderCode(),
                ]);
            } catch (UniqueConstraintViolationException $exception) {
                if ($attempt === 5) {
                    throw $exception;
                }
            }
        }

        throw new \RuntimeException('Gagal membuat kode pesanan unik.');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createInvoiceWithRetry(array $attributes): Invoice
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            try {
                return Invoice::query()->create([
                    ...$attributes,
                    'invoice_number' => $this->generateUniqueInvoiceNumber(),
                ]);
            } catch (UniqueConstraintViolationException $exception) {
                if ($attempt === 5) {
                    throw $exception;
                }
            }
        }

        throw new \RuntimeException('Gagal membuat nomor tagihan unik.');
    }

    private function generateUniqueOrderCode(): string
    {
        return 'ORD-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
    }

    private function generateUniqueInvoiceNumber(): string
    {
        return 'INV-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
    }

    /**
     * @param  array<string, float>  $defaults
     * @return array<string, float>
     */
    private function loadNumericSettings(array $defaults): array
    {
        $values = Setting::query()
            ->whereIn('key', array_keys($defaults))
            ->pluck('value', 'key');

        $resolved = [];

        foreach ($defaults as $key => $default) {
            $raw = $values->get($key);
            $resolved[$key] = ($raw === null || $raw === '' || ! is_numeric($raw))
                ? $default
                : (float) $raw;
        }

        return $resolved;
    }
}
