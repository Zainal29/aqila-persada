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
