<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Models\Branch;
use App\Models\BranchClass;
use App\Models\ClassSession;
use App\Models\Invoice;
use App\Models\MentorProfile;
use App\Models\Order;
use App\Models\Package;
use App\Models\SessionTracking;
use App\Models\Setting;
use App\Models\StudentReport;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Throwable;

class MentorOperationsService
{
    public const GPS_RADIUS_TOLERANCE_KM = 0.5;

    public const DEFAULT_DURATION_WARNING_PERCENT = 75;

    public function __construct(
        private readonly DistanceService $distanceService,
        private readonly ReportQrService $reportQrService,
    ) {}

    /**
     * Daftarkan atau ajukan ulang profil mentor (menghormati UNIQUE mentor_profiles.user_id).
     *
     * @param  array<string, mixed>  $data
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function applyProfile(
        User $user,
        array $data,
        ?UploadedFile $cvFile = null,
        ?UploadedFile $certificateFile = null,
    ): MentorProfile {
        if ($user->isBlocked()) {
            throw new AuthorizationException('Akun Anda sedang diblokir dan tidak dapat mengajukan profil mentor.');
        }

        $validator = Validator::make([
            'phone_wa' => $data['phone_wa'] ?? null,
            'service_type' => (string) ($data['service_type'] ?? 'keduanya'),
            'bio' => trim((string) ($data['bio'] ?? '')),
            'address' => trim((string) ($data['address'] ?? '')),
            'home_lat' => $data['home_lat'] ?? null,
            'home_lng' => $data['home_lng'] ?? null,
            'service_radius_km' => $data['service_radius_km'] ?? 10,
            'cv' => $cvFile,
            'certificate' => $certificateFile,
        ], [
            'phone_wa' => ['nullable', 'string', 'max:30'],
            'service_type' => ['required', 'in:reguler,privat,keduanya'],
            'bio' => ['nullable', 'string', 'max:2000'],
            'address' => ['nullable', 'string', 'max:255'],
            'home_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'home_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'service_radius_km' => ['required', 'integer', 'min:1', 'max:100'],
            'cv' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
            'certificate' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
        ], [
            'service_type.required' => 'Jenis layanan wajib dipilih.',
            'service_type.in' => 'Jenis layanan tidak valid.',
            'service_radius_km.min' => 'Radius layanan minimal 1 km.',
            'service_radius_km.max' => 'Radius layanan maksimal 100 km.',
            'cv.mimes' => 'File CV harus berformat PDF, JPG, atau PNG.',
            'certificate.mimes' => 'File sertifikat harus berformat PDF, JPG, atau PNG.',
        ]);

        $validated = $validator->validate();
        $serviceType = (string) $validated['service_type'];

        if (in_array($serviceType, ['privat', 'keduanya'], true)) {
            if ($validated['home_lat'] === null || $validated['home_lat'] === '' || $validated['home_lng'] === null || $validated['home_lng'] === '') {
                throw ValidationException::withMessages([
                    'home_lat' => 'Koordinat domisili (garis lintang dan garis bujur) wajib diisi untuk layanan privat.',
                ]);
            }
        }

        $normalizedPhone = null;
        if (filled($validated['phone_wa'] ?? null)) {
            $normalizedPhone = BookingService::normalizeIndonesianPhone((string) $validated['phone_wa']);
        }

        $existingBefore = MentorProfile::query()->where('user_id', $user->id)->first();
        if ($existingBefore instanceof MentorProfile && $existingBefore->status !== 'rejected') {
            $message = $existingBefore->status === 'approved'
                ? 'Profil mentor Anda sudah disetujui.'
                : 'Pengajuan mentor Anda masih menunggu verifikasi Admin Pusat.';

            throw ValidationException::withMessages([
                'profile' => $message,
            ]);
        }

        $newCvPath = null;
        $newCertificatePath = null;

        try {
            if ($cvFile instanceof UploadedFile) {
                $newCvPath = $this->storePrivateFile($cvFile, 'mentors/cv', 'cv');
            }

            if ($certificateFile instanceof UploadedFile) {
                $newCertificatePath = $this->storePrivateFile($certificateFile, 'mentors/certificates', 'certificate');
            }

            $cvPath = $newCvPath ?? $existingBefore?->cv_path;
            $certificatePath = $newCertificatePath ?? $existingBefore?->certificate_path;

            return DB::transaction(function () use ($user, $validated, $serviceType, $normalizedPhone, $cvPath, $certificatePath): MentorProfile {
                $lockedUser = User::query()
                    ->whereKey($user->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $existing = MentorProfile::query()
                    ->where('user_id', $lockedUser->id)
                    ->lockForUpdate()
                    ->first();

                if ($existing instanceof MentorProfile && $existing->status !== 'rejected') {
                    throw ValidationException::withMessages([
                        'profile' => 'Pengajuan mentor sudah ada dan tidak dapat diajukan ulang saat ini.',
                    ]);
                }

                if ($normalizedPhone !== null) {
                    $lockedUser->phone_wa = $normalizedPhone;
                    $lockedUser->save();
                }

                $payload = [
                    'service_type' => $serviceType,
                    'bio' => ($validated['bio'] ?? '') !== '' ? (string) $validated['bio'] : null,
                    'address' => ($validated['address'] ?? '') !== '' ? (string) $validated['address'] : null,
                    'home_lat' => filled($validated['home_lat'] ?? null) ? number_format((float) $validated['home_lat'], 7, '.', '') : null,
                    'home_lng' => filled($validated['home_lng'] ?? null) ? number_format((float) $validated['home_lng'], 7, '.', '') : null,
                    'service_radius_km' => (int) $validated['service_radius_km'],
                    'cv_path' => $cvPath,
                    'certificate_path' => $certificatePath,
                    'status' => 'pending',
                    'rejection_reason' => null,
                    'verified_by' => null,
                    'verified_at' => null,
                ];

                if ($existing instanceof MentorProfile) {
                    $existing->fill($payload)->save();

                    return $existing;
                }

                return MentorProfile::query()->create([
                    'user_id' => $lockedUser->id,
                    ...$payload,
                ]);
            });
        } catch (Throwable $exception) {
            $toDelete = array_values(array_filter([$newCvPath, $newCertificatePath]));
            if ($toDelete !== []) {
                Storage::disk('local')->delete($toDelete);
            }

            throw $exception;
        }
    }

    /**
     * Ajukan atau ajukan ulang 1 cabang mandiri milik mentor (UNIQUE branches.mentor_id).
     *
     * @param  array<string, mixed>  $data
     * @param  list<UploadedFile>  $photos
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function applyBranch(User $user, array $data, array $photos = []): Branch
    {
        $profile = $this->requireApprovedMentor($user);

        $validator = Validator::make([
            'name' => trim((string) ($data['name'] ?? '')),
            'address' => trim((string) ($data['address'] ?? '')),
            'lat' => $data['lat'] ?? null,
            'lng' => $data['lng'] ?? null,
            'capacity' => $data['capacity'] ?? null,
            'schedule_note' => trim((string) ($data['schedule_note'] ?? '')),
            'agreement_accepted' => (bool) ($data['agreement_accepted'] ?? false),
            'photos' => $photos,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:255'],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'capacity' => ['required', 'integer', 'min:1', 'max:100'],
            'schedule_note' => ['nullable', 'string', 'max:1000'],
            'agreement_accepted' => ['accepted'],
            'photos' => ['array', 'max:5'],
            'photos.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'name.required' => 'Nama cabang wajib diisi.',
            'address.required' => 'Alamat cabang wajib diisi.',
            'lat.required' => 'Koordinat latitude wajib diisi.',
            'lng.required' => 'Koordinat longitude wajib diisi.',
            'capacity.required' => 'Kapasitas maksimal siswa wajib diisi.',
            'agreement_accepted.accepted' => 'Anda wajib menyetujui komitmen cabang mandiri.',
            'photos.max' => 'Maksimal 5 foto cabang.',
        ]);

        $validated = $validator->validate();

        $existingBefore = Branch::query()->where('mentor_id', $profile->id)->first();
        if ($existingBefore instanceof Branch && $existingBefore->status !== 'rejected') {
            $message = match ($existingBefore->status) {
                'approved' => 'Anda sudah memiliki cabang mandiri yang disetujui.',
                'pending', 'survey' => 'Pengajuan cabang mandiri Anda sedang diproses Admin Pusat.',
                'revoked' => 'Cabang mandiri Anda sebelumnya dicabut. Hubungi Admin Pusat untuk penanganan lebih lanjut.',
                default => 'Anda sudah memiliki data cabang mandiri.',
            };

            throw ValidationException::withMessages([
                'branch' => $message,
            ]);
        }

        $storedPhotos = [];

        try {
            foreach ($photos as $photo) {
                $stored = $photo->store('branches/photos', 'public');
                if ($stored === false) {
                    throw ValidationException::withMessages([
                        'photos' => 'Gagal menyimpan foto cabang.',
                    ]);
                }
                $storedPhotos[] = $stored;
            }

            /** @var array{branch: Branch, replaced_photos: list<string>} $result */
            $result = DB::transaction(function () use ($profile, $validated, $storedPhotos): array {
                $existing = Branch::query()
                    ->where('mentor_id', $profile->id)
                    ->lockForUpdate()
                    ->first();

                if ($existing instanceof Branch && $existing->status !== 'rejected') {
                    throw ValidationException::withMessages([
                        'branch' => 'Satu mentor maksimal memiliki satu cabang mandiri.',
                    ]);
                }

                $replacedPhotos = [];
                if ($storedPhotos !== [] && $existing instanceof Branch && is_array($existing->photos)) {
                    foreach ($existing->photos as $oldPath) {
                        if ($oldPath !== '' && ! in_array($oldPath, $storedPhotos, true)) {
                            $replacedPhotos[] = $oldPath;
                        }
                    }
                }

                $payload = [
                    'name' => (string) $validated['name'],
                    'is_central' => false,
                    'address' => (string) $validated['address'],
                    'lat' => number_format((float) $validated['lat'], 7, '.', ''),
                    'lng' => number_format((float) $validated['lng'], 7, '.', ''),
                    'capacity' => (int) $validated['capacity'],
                    'schedule_note' => ($validated['schedule_note'] ?? '') !== '' ? (string) $validated['schedule_note'] : null,
                    'photos' => $storedPhotos !== [] ? $storedPhotos : ($existing instanceof Branch ? $existing->photos : null),
                    'status' => 'pending',
                    'rejection_reason' => null,
                    'agreement_accepted_at' => now(),
                    'purple_verified_at' => null,
                    'verified_by' => null,
                ];

                if ($existing instanceof Branch) {
                    $existing->fill($payload)->save();

                    return [
                        'branch' => $existing,
                        'replaced_photos' => $replacedPhotos,
                    ];
                }

                return [
                    'branch' => Branch::query()->create([
                        'mentor_id' => $profile->id,
                        ...$payload,
                    ]),
                    'replaced_photos' => $replacedPhotos,
                ];
            });
        } catch (Throwable $exception) {
            if ($storedPhotos !== []) {
                Storage::disk('public')->delete($storedPhotos);
            }

            throw $exception;
        }

        if ($result['replaced_photos'] !== []) {
            Storage::disk('public')->delete($result['replaced_photos']);
        }

        return $result['branch'];
    }

    /**
     * Ajukan kelas reguler baru di cabang mandiri mentor yang sudah disetujui.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function createBranchClass(User $user, array $data): BranchClass
    {
        $profile = $this->requireApprovedMentor($user);

        $validator = Validator::make([
            'package_id' => $data['package_id'] ?? null,
            'title' => trim((string) ($data['title'] ?? '')),
            'day_schedule' => trim((string) ($data['day_schedule'] ?? '')),
            'seat_capacity' => $data['seat_capacity'] ?? null,
        ], [
            'package_id' => ['required', 'integer', 'exists:packages,id'],
            'title' => ['required', 'string', 'max:255'],
            'day_schedule' => ['required', 'string', 'max:100'],
            'seat_capacity' => ['required', 'integer', 'min:1'],
        ], [
            'package_id.required' => 'Paket kelas reguler wajib dipilih.',
            'title.required' => 'Judul kelas wajib diisi.',
            'day_schedule.required' => 'Jadwal hari dan jam wajib diisi.',
            'seat_capacity.required' => 'Kapasitas kursi wajib diisi.',
        ]);

        $validated = $validator->validate();

        return DB::transaction(function () use ($profile, $validated): BranchClass {
            $branch = Branch::query()
                ->where('mentor_id', $profile->id)
                ->lockForUpdate()
                ->first();

            if (! $branch instanceof Branch || $branch->status !== 'approved') {
                throw ValidationException::withMessages([
                    'branch' => 'Cabang mandiri Anda harus berstatus disetujui sebelum mengajukan kelas reguler.',
                ]);
            }

            $package = Package::query()->find($validated['package_id']);
            if (! $package instanceof Package || ! $package->is_active || $package->class_type !== 'reguler') {
                throw ValidationException::withMessages([
                    'package_id' => 'Hanya paket kelas reguler aktif yang dapat dipilih.',
                ]);
            }

            $seatCapacity = (int) $validated['seat_capacity'];
            if ($seatCapacity > $branch->capacity) {
                throw ValidationException::withMessages([
                    'seat_capacity' => 'Kapasitas kursi tidak boleh melebihi kapasitas cabang ('.$branch->capacity.' siswa).',
                ]);
            }

            return BranchClass::query()->create([
                'branch_id' => $branch->id,
                'package_id' => $package->id,
                'title' => (string) $validated['title'],
                'day_schedule' => (string) $validated['day_schedule'],
                'seat_capacity' => $seatCapacity,
                'seats_taken' => 0,
                'status' => 'pending',
            ]);
        });
    }

    /**
     * Terima atau tolak penugasan sesi milik mentor.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function respondToSession(User $user, ClassSession $session, bool $accept, ?string $note = null): ClassSession
    {
        $profile = $this->requireApprovedMentor($user);

        return DB::transaction(function () use ($profile, $session, $accept, $note): ClassSession {
            $lockedSession = ClassSession::query()
                ->whereKey($session->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->assertMentorOwnsPaidSession($profile, $lockedSession);

            if (! in_array($lockedSession->status, ['scheduled', 'rescheduled'], true)) {
                throw ValidationException::withMessages([
                    'session' => 'Sesi ini sudah berjalan, selesai, atau dibatalkan.',
                ]);
            }

            if ($lockedSession->mentor_response !== 'pending') {
                throw ValidationException::withMessages([
                    'session' => 'Sesi ini sudah Anda konfirmasi sebelumnya.',
                ]);
            }

            $lockedSession->mentor_response = $accept ? 'accepted' : 'rejected';

            $cleanNote = trim((string) ($note ?? ''));
            if ($cleanNote !== '') {
                $lockedSession->attendance_note = $cleanNote;
            }

            $lockedSession->save();

            return $lockedSession;
        });
    }

    /**
     * Tandai mentor mulai berangkat menuju lokasi sesi.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function markDeparting(User $user, ClassSession $session, ?float $lat = null, ?float $lng = null): ClassSession
    {
        $profile = $this->requireApprovedMentor($user);

        if (($lat === null) !== ($lng === null)) {
            throw ValidationException::withMessages([
                'coordinates' => 'Garis lintang dan garis bujur harus diisi keduanya atau dikosongkan.',
            ]);
        }

        if ($lat !== null && $lng !== null) {
            $this->validateCoordinates($lat, $lng);
        }

        return DB::transaction(function () use ($profile, $session, $lat, $lng): ClassSession {
            $lockedSession = ClassSession::query()
                ->whereKey($session->id)
                ->lockForUpdate()
                ->firstOrFail();

            $order = $this->assertMentorOwnsPaidSession($profile, $lockedSession);

            if ($lockedSession->mentor_response !== 'accepted') {
                throw ValidationException::withMessages([
                    'session' => 'Konfirmasi terima sesi terlebih dahulu sebelum berangkat.',
                ]);
            }

            if (! in_array($lockedSession->status, ['scheduled', 'rescheduled'], true)) {
                throw ValidationException::withMessages([
                    'session' => 'Sesi tidak dalam status siap berangkat.',
                ]);
            }

            $now = now();
            $lockedSession->status = 'departing';
            $lockedSession->departed_at = $now;
            $lockedSession->save();

            if ($lat !== null && $lng !== null) {
                $this->insertTrackingPoint($profile, $order, $lockedSession, $lat, $lng, $now);
            }

            return $lockedSession;
        });
    }

    /**
     * Simpan titik GPS terbaru mentor selama perjalanan atau sesi berlangsung.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function recordTracking(User $user, ClassSession $session, float $lat, float $lng): SessionTracking
    {
        $profile = $this->requireApprovedMentor($user);
        $this->validateCoordinates($lat, $lng);

        return DB::transaction(function () use ($profile, $session, $lat, $lng): SessionTracking {
            $lockedSession = ClassSession::query()
                ->whereKey($session->id)
                ->lockForUpdate()
                ->firstOrFail();

            $order = $this->assertMentorOwnsPaidSession($profile, $lockedSession);

            if (! in_array($lockedSession->status, ['departing', 'arrived', 'ongoing'], true)) {
                throw ValidationException::withMessages([
                    'session' => 'Pelacakan GPS hanya aktif saat sesi berstatus berangkat, tiba, atau berlangsung.',
                ]);
            }

            return $this->insertTrackingPoint($profile, $order, $lockedSession, $lat, $lng, now());
        });
    }

    /**
     * Tandai mentor tiba di lokasi dengan koordinat GPS dan evaluasi radius 500 m.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function markArrived(User $user, ClassSession $session, float $lat, float $lng): ClassSession
    {
        $profile = $this->requireApprovedMentor($user);
        $this->validateCoordinates($lat, $lng);

        return DB::transaction(function () use ($profile, $session, $lat, $lng): ClassSession {
            $lockedSession = ClassSession::query()
                ->whereKey($session->id)
                ->lockForUpdate()
                ->firstOrFail();

            $order = $this->assertMentorOwnsPaidSession($profile, $lockedSession);

            if ($lockedSession->mentor_response !== 'accepted') {
                throw ValidationException::withMessages([
                    'session' => 'Konfirmasi terima sesi terlebih dahulu sebelum mencatat kedatangan.',
                ]);
            }

            if (! in_array($lockedSession->status, ['scheduled', 'rescheduled', 'departing'], true)) {
                throw ValidationException::withMessages([
                    'session' => 'Status sesi tidak valid untuk pencatatan kedatangan.',
                ]);
            }

            $now = now();
            $lockedSession->status = 'arrived';
            $lockedSession->arrived_at = $now;
            $lockedSession->arrived_lat = number_format($lat, 7, '.', '');
            $lockedSession->arrived_lng = number_format($lng, 7, '.', '');
            $lockedSession->save();

            $this->insertTrackingPoint($profile, $order, $lockedSession, $lat, $lng, $now);

            return $lockedSession;
        });
    }

    /**
     * Mulai sesi mengajar setelah mentor tiba di lokasi.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function startSession(User $user, ClassSession $session): ClassSession
    {
        $profile = $this->requireApprovedMentor($user);

        return DB::transaction(function () use ($profile, $session): ClassSession {
            $lockedSession = ClassSession::query()
                ->whereKey($session->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->assertMentorOwnsPaidSession($profile, $lockedSession);

            if ($lockedSession->status !== 'arrived') {
                throw ValidationException::withMessages([
                    'session' => 'Catat kedatangan lokasi terlebih dahulu sebelum memulai sesi.',
                ]);
            }

            $lockedSession->status = 'ongoing';
            $lockedSession->started_at = now();
            $lockedSession->save();

            return $lockedSession;
        });
    }

    /**
     * Selesaikan sesi, simpan absensi/foto tidak hadir, tandai duration_flagged bila durasi kurang.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function completeSession(
        User $user,
        ClassSession $session,
        bool $studentPresent,
        bool $earlyFinishApprovedByParent = false,
        ?string $attendanceNote = null,
        ?UploadedFile $noShowPhoto = null,
    ): ClassSession {
        $profile = $this->requireApprovedMentor($user);

        $allowedStatuses = $studentPresent ? ['ongoing'] : ['arrived', 'ongoing'];
        $sessionCheck = ClassSession::query()->with('order.latestInvoice')->findOrFail($session->id);
        $assignedMentorId = $sessionCheck->mentor_id ?? ($sessionCheck->order instanceof Order ? $sessionCheck->order->mentor_id : null);
        if ($assignedMentorId !== $profile->id) {
            throw new AuthorizationException('Sesi ini bukan penugasan Anda.');
        }

        if (! in_array($sessionCheck->status, $allowedStatuses, true)) {
            throw ValidationException::withMessages([
                'session' => $studentPresent
                    ? 'Mulai sesi terlebih dahulu sebelum menyelesaikan sesi.'
                    : 'Catat kedatangan terlebih dahulu sebelum menandai siswa tidak hadir.',
            ]);
        }

        $photoPath = null;
        if (! $studentPresent) {
            if (! $noShowPhoto instanceof UploadedFile) {
                throw ValidationException::withMessages([
                    'no_show_photo' => 'Foto bukti wajib diunggah saat siswa tidak hadir.',
                ]);
            }

            Validator::make(
                ['no_show_photo' => $noShowPhoto],
                ['no_show_photo' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png', 'max:4096']],
                ['no_show_photo.mimes' => 'Foto bukti tidak hadir harus berformat JPG atau PNG.'],
            )->validate();

            $photoPath = $this->storePrivateFile($noShowPhoto, 'sessions/no-show', 'no_show_photo');
        }

        try {
            return DB::transaction(function () use ($profile, $session, $studentPresent, $earlyFinishApprovedByParent, $attendanceNote, $photoPath): ClassSession {
                $lockedSession = ClassSession::query()
                    ->whereKey($session->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $order = $this->assertMentorOwnsPaidSession($profile, $lockedSession);

                $allowedStatuses = $studentPresent ? ['ongoing'] : ['arrived', 'ongoing'];
                if (! in_array($lockedSession->status, $allowedStatuses, true)) {
                    throw ValidationException::withMessages([
                        'session' => $studentPresent
                            ? 'Mulai sesi terlebih dahulu sebelum menyelesaikan sesi.'
                            : 'Catat kedatangan terlebih dahulu sebelum menandai siswa tidak hadir.',
                    ]);
                }

                $now = now();
                $actualMinutes = $lockedSession->started_at !== null
                    ? max(0, (int) round($lockedSession->started_at->diffInMinutes($now)))
                    : 0;

                $warningPercent = $this->getDurationWarningPercent();
                $packageDuration = $order->package instanceof Package ? max(1, (int) $order->package->duration_minutes) : 90;
                $minRequiredMinutes = ($packageDuration * $warningPercent) / 100;

                $durationFlagged = $studentPresent
                    && ! $earlyFinishApprovedByParent
                    && $actualMinutes < $minRequiredMinutes;

                $lockedSession->status = 'completed';
                $lockedSession->student_present = $studentPresent;
                $lockedSession->early_finish_approved_by_parent = $studentPresent && $earlyFinishApprovedByParent;
                $lockedSession->no_show_photo_path = $photoPath;
                $lockedSession->ended_at = $now;
                $lockedSession->actual_minutes = $actualMinutes;
                $lockedSession->duration_flagged = $durationFlagged;

                $cleanNote = trim((string) ($attendanceNote ?? ''));
                if ($cleanNote !== '') {
                    $lockedSession->attendance_note = $cleanNote;
                }

                $lockedSession->save();

                $remaining = max(0, (int) $order->remaining_sessions - 1);
                $order->remaining_sessions = $remaining;

                if ($remaining === 0) {
                    $order->status = 'completed';
                }

                $order->save();

                return $lockedSession;
            });
        } catch (Throwable $exception) {
            if ($photoPath !== null) {
                Storage::disk('local')->delete($photoPath);
            }

            throw $exception;
        }
    }

    /**
     * Terbitkan rapor QR baru untuk pesanan lunas yang diajarkan mentor ini.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function issueReport(User $user, Order $order, string $summary): StudentReport
    {
        $profile = $this->requireApprovedMentor($user);

        $cleanSummary = trim($summary);
        if ($cleanSummary === '') {
            throw ValidationException::withMessages([
                'summary' => 'Ringkasan perkembangan siswa wajib diisi.',
            ]);
        }

        if (mb_strlen($cleanSummary) > 3000) {
            throw ValidationException::withMessages([
                'summary' => 'Ringkasan rapor maksimal 3.000 karakter.',
            ]);
        }

        return DB::transaction(function () use ($profile, $order, $cleanSummary): StudentReport {
            $lockedOrder = Order::query()
                ->with('latestInvoice')
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->mentor_id !== $profile->id) {
                throw new AuthorizationException('Anda tidak berhak menerbitkan rapor untuk pesanan mentor lain.');
            }

            $latestInvoice = $lockedOrder->latestInvoice;
            if (! in_array($lockedOrder->status, ['active', 'completed'], true)
                || ! $latestInvoice instanceof Invoice
                || $latestInvoice->status !== InvoiceStatus::Paid) {
                throw ValidationException::withMessages([
                    'order' => 'Rapor hanya dapat diterbitkan untuk pesanan lunas yang aktif atau selesai.',
                ]);
            }

            do {
                $token = $this->reportQrService->generateToken();
            } while (StudentReport::query()->where('qr_token', $token)->exists());

            return StudentReport::query()->create([
                'order_id' => $lockedOrder->id,
                'student_id' => $lockedOrder->student_id,
                'mentor_id' => $profile->id,
                'qr_token' => $token,
                'summary' => $cleanSummary,
                'issued_at' => now(),
            ]);
        });
    }

    /**
     * @throws AuthorizationException
     */
    public function requireApprovedMentor(User $user): MentorProfile
    {
        if ($user->isBlocked()) {
            throw new AuthorizationException('Akun Anda sedang diblokir.');
        }

        $profile = MentorProfile::query()->where('user_id', $user->id)->first();

        if (! $profile instanceof MentorProfile || $profile->status !== 'approved') {
            throw new AuthorizationException('Fitur ini hanya tersedia untuk mentor yang sudah disetujui.');
        }

        return $profile;
    }

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    private function assertMentorOwnsPaidSession(MentorProfile $profile, ClassSession $session): Order
    {
        $order = Order::query()
            ->with(['latestInvoice', 'package', 'branch'])
            ->whereKey($session->order_id)
            ->lockForUpdate()
            ->firstOrFail();

        $assignedMentorId = $session->mentor_id ?? $order->mentor_id;
        if ($assignedMentorId !== $profile->id) {
            throw new AuthorizationException('Sesi ini bukan penugasan Anda.');
        }

        $latestInvoice = $order->latestInvoice;
        if ($order->status !== 'active' || ! $latestInvoice instanceof Invoice || $latestInvoice->status !== InvoiceStatus::Paid) {
            throw ValidationException::withMessages([
                'session' => 'Sesi hanya dapat diproses pada pesanan yang sudah lunas dan aktif.',
            ]);
        }

        return $order;
    }

    private function insertTrackingPoint(
        MentorProfile $profile,
        Order $order,
        ClassSession $session,
        float $lat,
        float $lng,
        CarbonInterface $recordedAt,
    ): SessionTracking {
        $isOutOfRadius = $this->evaluateOutOfRadius($order, $lat, $lng);

        return SessionTracking::query()->create([
            'class_session_id' => $session->id,
            'mentor_id' => $profile->id,
            'lat' => number_format($lat, 7, '.', ''),
            'lng' => number_format($lng, 7, '.', ''),
            'is_out_of_radius' => $isOutOfRadius,
            'recorded_at' => $recordedAt,
        ]);
    }

    private function evaluateOutOfRadius(Order $order, float $lat, float $lng): bool
    {
        if ($order->class_type === 'privat') {
            if ($order->student_lat === null || $order->student_lng === null) {
                return false;
            }

            return $this->distanceService->haversineKm(
                $lat,
                $lng,
                (float) $order->student_lat,
                (float) $order->student_lng,
            ) > self::GPS_RADIUS_TOLERANCE_KM;
        }

        if ($order->branch instanceof Branch) {
            if (! is_numeric($order->branch->lat) || ! is_numeric($order->branch->lng)) {
                return false;
            }

            return $this->distanceService->haversineKm(
                $lat,
                $lng,
                (float) $order->branch->lat,
                (float) $order->branch->lng,
            ) > self::GPS_RADIUS_TOLERANCE_KM;
        }

        return false;
    }

    /**
     * @throws ValidationException
     */
    private function validateCoordinates(float $lat, float $lng): void
    {
        if (! is_finite($lat) || ! is_finite($lng) || $lat < -90.0 || $lat > 90.0 || $lng < -180.0 || $lng > 180.0) {
            throw ValidationException::withMessages([
                'coordinates' => 'Koordinat GPS tidak valid.',
            ]);
        }
    }

    /**
     * @throws ValidationException
     */
    private function storePrivateFile(UploadedFile $file, string $directory, string $errorKey): string
    {
        $path = $file->store($directory, 'local');

        if ($path === false) {
            throw ValidationException::withMessages([
                $errorKey => 'Gagal mengunggah file ke penyimpanan privat.',
            ]);
        }

        return $path;
    }

    private function getDurationWarningPercent(): int
    {
        $raw = Setting::query()->where('key', 'duration_warning_percent')->value('value');

        if ($raw === null || $raw === '' || ! is_numeric($raw)) {
            return self::DEFAULT_DURATION_WARNING_PERCENT;
        }

        return max(1, min(100, (int) $raw));
    }
}
