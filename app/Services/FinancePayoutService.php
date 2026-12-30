<?php

namespace App\Services;

use App\Models\Affiliate;
use App\Models\AffiliateCommission;
use App\Models\Branch;
use App\Models\ClassSession;
use App\Models\MentorPayout;
use App\Models\MentorProfile;
use App\Models\Order;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Throwable;

class FinancePayoutService
{
    /**
     * Tandai komisi afiliator siap dicairkan (pending -> eligible).
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function markCommissionEligible(User $actor, AffiliateCommission $commission): AffiliateCommission
    {
        $this->assertOwner($actor);

        return DB::transaction(function () use ($commission): AffiliateCommission {
            $locked = AffiliateCommission::query()
                ->with('affiliate')
                ->whereKey($commission->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => 'Hanya komisi berstatus menunggu yang dapat ditandai siap cair.',
                ]);
            }

            if ($locked->affiliate instanceof Affiliate && $locked->affiliate->status === 'blocked') {
                throw ValidationException::withMessages([
                    'affiliate' => 'Akun afiliator sedang diblokir. Aktifkan kembali sebelum menyetujui pencairan komisi.',
                ]);
            }

            $locked->status = 'eligible';
            $locked->save();

            return $locked;
        });
    }

    /**
     * Cairkan komisi afiliator siap cair (eligible -> paid) beserta bukti transfer privat.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function payCommission(
        User $actor,
        AffiliateCommission $commission,
        UploadedFile $transferProof,
    ): AffiliateCommission {
        $this->assertOwner($actor);

        $commission->loadMissing('affiliate');
        if ($commission->status !== 'eligible') {
            throw ValidationException::withMessages([
                'status' => 'Komisi harus berstatus siap cair sebelum dibayar.',
            ]);
        }

        if ($commission->affiliate instanceof Affiliate && $commission->affiliate->status === 'blocked') {
            throw ValidationException::withMessages([
                'affiliate' => 'Akun afiliator sedang diblokir dan tidak dapat dibayarkan komisinya.',
            ]);
        }

        $proofPath = $this->storePrivateProof($transferProof, 'payouts/affiliate-commissions');

        try {
            return DB::transaction(function () use ($actor, $commission, $proofPath): AffiliateCommission {
                $locked = AffiliateCommission::query()
                    ->with('affiliate')
                    ->whereKey($commission->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($locked->status !== 'eligible') {
                    throw ValidationException::withMessages([
                        'status' => 'Komisi harus berstatus siap cair sebelum dibayar.',
                    ]);
                }

                if ($locked->affiliate instanceof Affiliate && $locked->affiliate->status === 'blocked') {
                    throw ValidationException::withMessages([
                        'affiliate' => 'Akun afiliator sedang diblokir dan tidak dapat dibayarkan komisinya.',
                    ]);
                }

                $locked->status = 'paid';
                $locked->transfer_proof_path = $proofPath;
                $locked->processed_by = $actor->id;
                $locked->paid_at = now();
                $locked->save();

                return $locked;
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($proofPath);
            throw $exception;
        }
    }

    /**
     * Batalkan komisi afiliator yang belum dibayar (pending|eligible -> cancelled).
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function cancelCommission(User $actor, AffiliateCommission $commission): AffiliateCommission
    {
        $this->assertOwner($actor);

        return DB::transaction(function () use ($actor, $commission): AffiliateCommission {
            $locked = AffiliateCommission::query()
                ->whereKey($commission->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($locked->status, ['pending', 'eligible'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Komisi yang sudah dibayar atau dibatalkan tidak dapat diubah lagi.',
                ]);
            }

            $locked->status = 'cancelled';
            $locked->processed_by = $actor->id;
            $locked->save();

            return $locked;
        });
    }

    /**
     * Buat catatan pencairan honor mengajar atau komisi cabang mentor baru (status pending).
     *
     * @param  array<string, mixed>  $data
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function createMentorPayout(User $actor, array $data): MentorPayout
    {
        $this->assertOwner($actor);

        $validated = Validator::make([
            'mentor_id' => $data['mentor_id'] ?? null,
            'payout_type' => (string) ($data['payout_type'] ?? 'teaching'),
            'amount' => $data['amount'] ?? null,
            'class_session_id' => ($data['class_session_id'] ?? null) !== '' ? ($data['class_session_id'] ?? null) : null,
            'branch_id' => ($data['branch_id'] ?? null) !== '' ? ($data['branch_id'] ?? null) : null,
        ], [
            'mentor_id' => ['required', 'integer', 'exists:mentor_profiles,id'],
            'payout_type' => ['required', 'in:teaching,branch_commission'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999.99'],
            'class_session_id' => ['nullable', 'integer', 'exists:class_sessions,id'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
        ], [
            'mentor_id.required' => 'Mentor wajib dipilih.',
            'payout_type.in' => 'Jenis pencairan harus teaching atau branch_commission.',
            'amount.gt' => 'Nominal pencairan harus lebih dari 0.',
        ])->validate();

        return DB::transaction(function () use ($validated): MentorPayout {
            $mentor = MentorProfile::query()->findOrFail((int) $validated['mentor_id']);
            $payoutType = (string) $validated['payout_type'];
            $classSessionId = $validated['class_session_id'] !== null ? (int) $validated['class_session_id'] : null;
            $branchId = $validated['branch_id'] !== null ? (int) $validated['branch_id'] : null;

            if ($payoutType === 'teaching' && $classSessionId !== null) {
                $session = ClassSession::query()->with('order')->findOrFail($classSessionId);
                $assignedMentorId = $session->mentor_id ?? ($session->order instanceof Order ? $session->order->mentor_id : null);

                if ($assignedMentorId !== $mentor->id) {
                    throw ValidationException::withMessages([
                        'class_session_id' => 'Sesi yang dipilih bukan penugasan mentor tersebut.',
                    ]);
                }

                if ($session->status !== 'completed') {
                    throw ValidationException::withMessages([
                        'class_session_id' => 'Honor mengajar hanya dapat dicairkan untuk sesi yang sudah selesai.',
                    ]);
                }

                $duplicate = MentorPayout::query()
                    ->where('class_session_id', $classSessionId)
                    ->where('payout_type', 'teaching')
                    ->lockForUpdate()
                    ->exists();

                if ($duplicate) {
                    throw ValidationException::withMessages([
                        'class_session_id' => 'Honor mengajar untuk sesi ini sudah pernah dicatat.',
                    ]);
                }
            }

            if ($payoutType === 'branch_commission' && $branchId !== null) {
                $branch = Branch::query()->findOrFail($branchId);
                if ($branch->mentor_id !== $mentor->id) {
                    throw ValidationException::withMessages([
                        'branch_id' => 'Cabang yang dipilih bukan milik mentor tersebut.',
                    ]);
                }
            }

            try {
                return MentorPayout::query()->create([
                    'mentor_id' => $mentor->id,
                    'class_session_id' => $payoutType === 'teaching' ? $classSessionId : null,
                    'branch_id' => $payoutType === 'branch_commission' ? $branchId : null,
                    'payout_type' => $payoutType,
                    'amount' => number_format((float) $validated['amount'], 2, '.', ''),
                    'status' => 'pending',
                ]);
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages([
                    'class_session_id' => 'Honor mengajar untuk sesi ini sudah pernah dicatat.',
                ]);
            }
        });
    }

    /**
     * Tahan pencairan honor mentor (pending -> held) dengan alasan wajib.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function holdMentorPayout(User $actor, MentorPayout $payout, string $reason): MentorPayout
    {
        $this->assertOwner($actor);

        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw ValidationException::withMessages([
                'hold_reason' => 'Alasan penahanan wajib diisi.',
            ]);
        }

        if (mb_strlen($cleanReason) > 1000) {
            throw ValidationException::withMessages([
                'hold_reason' => 'Alasan penahanan maksimal 1.000 karakter.',
            ]);
        }

        return DB::transaction(function () use ($payout, $cleanReason): MentorPayout {
            $locked = MentorPayout::query()
                ->whereKey($payout->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => 'Hanya pencairan berstatus menunggu yang dapat ditahan.',
                ]);
            }

            $locked->status = 'held';
            $locked->hold_reason = $cleanReason;
            $locked->save();

            return $locked;
        });
    }

    /**
     * Lepas status tahan pencairan honor mentor (held -> pending).
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function releaseMentorPayout(User $actor, MentorPayout $payout): MentorPayout
    {
        $this->assertOwner($actor);

        return DB::transaction(function () use ($payout): MentorPayout {
            $locked = MentorPayout::query()
                ->whereKey($payout->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'held') {
                throw ValidationException::withMessages([
                    'status' => 'Hanya pencairan berstatus ditahan yang dapat dilepas.',
                ]);
            }

            $locked->status = 'pending';
            $locked->hold_reason = null;
            $locked->save();

            return $locked;
        });
    }

    /**
     * Bayarkan pencairan mentor (pending -> paid) beserta bukti transfer privat.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function payMentorPayout(
        User $actor,
        MentorPayout $payout,
        UploadedFile $transferProof,
    ): MentorPayout {
        $this->assertOwner($actor);

        if ($payout->status !== 'pending') {
            throw ValidationException::withMessages([
                'status' => $payout->status === 'held'
                    ? 'Lepas status tahan terlebih dahulu sebelum membayar pencairan ini.'
                    : 'Pencairan ini sudah dibayar.',
            ]);
        }

        $proofPath = $this->storePrivateProof($transferProof, 'payouts/mentor-payouts');

        try {
            return DB::transaction(function () use ($actor, $payout, $proofPath): MentorPayout {
                $locked = MentorPayout::query()
                    ->whereKey($payout->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($locked->status !== 'pending') {
                    throw ValidationException::withMessages([
                        'status' => $locked->status === 'held'
                            ? 'Lepas status tahan terlebih dahulu sebelum membayar pencairan ini.'
                            : 'Pencairan ini sudah dibayar.',
                    ]);
                }

                $locked->status = 'paid';
                $locked->hold_reason = null;
                $locked->transfer_proof_path = $proofPath;
                $locked->processed_by = $actor->id;
                $locked->paid_at = now();
                $locked->save();

                return $locked;
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($proofPath);
            throw $exception;
        }
    }

    /**
     * @throws AuthorizationException
     */
    private function assertOwner(User $actor): void
    {
        if ($actor->isBlocked() || ! $actor->hasRole('pemilik')) {
            throw new AuthorizationException('Hanya Pemilik yang berhak memproses transaksi pencairan ini.');
        }
    }

    /**
     * @throws ValidationException
     */
    private function storePrivateProof(UploadedFile $file, string $directory): string
    {
        Validator::make(
            ['transfer_proof' => $file],
            ['transfer_proof' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096']],
            ['transfer_proof.mimes' => 'Bukti transfer harus berformat PDF, JPG, atau PNG.'],
        )->validate();

        $path = $file->store($directory, 'local');

        if ($path === false) {
            throw ValidationException::withMessages([
                'transfer_proof' => 'Gagal menyimpan bukti transfer ke penyimpanan privat.',
            ]);
        }

        return $path;
    }
}
