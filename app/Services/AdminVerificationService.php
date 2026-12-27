<?php

namespace App\Services;

use App\Models\Affiliate;
use App\Models\Branch;
use App\Models\BranchClass;
use App\Models\MentorProfile;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminVerificationService
{
    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function approveMentor(User $actor, MentorProfile $profile): MentorProfile
    {
        $this->assertOwnerActor($actor);

        return DB::transaction(function () use ($actor, $profile): MentorProfile {
            /** @var MentorProfile $locked */
            $locked = MentorProfile::query()
                ->lockForUpdate()
                ->findOrFail($profile->id);

            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => 'Hanya pengajuan mentor berstatus menunggu yang dapat disetujui.',
                ]);
            }

            $user = User::query()
                ->lockForUpdate()
                ->find($locked->user_id);

            if (! $user instanceof User || $user->isBlocked()) {
                throw ValidationException::withMessages([
                    'user' => 'Akun pengguna tidak ditemukan atau sedang diblokir.',
                ]);
            }

            $locked->status = 'approved';
            $locked->rejection_reason = null;
            $locked->verified_by = $actor->id;
            $locked->verified_at = now();
            $locked->save();

            $user->assignRole('mentor');

            return $locked;
        });
    }

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function rejectMentor(User $actor, MentorProfile $profile, string $reason): MentorProfile
    {
        $this->assertOwnerActor($actor);
        $cleanReason = $this->requireReason($reason, 'Alasan penolakan mentor wajib diisi.');

        return DB::transaction(function () use ($actor, $profile, $cleanReason): MentorProfile {
            /** @var MentorProfile $locked */
            $locked = MentorProfile::query()
                ->lockForUpdate()
                ->findOrFail($profile->id);

            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => 'Hanya pengajuan mentor berstatus menunggu yang dapat ditolak.',
                ]);
            }

            $locked->status = 'rejected';
            $locked->rejection_reason = $cleanReason;
            $locked->verified_by = $actor->id;
            $locked->verified_at = now();
            $locked->save();

            return $locked;
        });
    }

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function markBranchSurvey(User $actor, Branch $branch): Branch
    {
        $this->assertOwnerActor($actor);

        return DB::transaction(function () use ($actor, $branch): Branch {
            /** @var Branch $locked */
            $locked = Branch::query()
                ->lockForUpdate()
                ->findOrFail($branch->id);

            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => 'Hanya cabang berstatus menunggu yang dapat dipindahkan ke tahap survei.',
                ]);
            }

            $locked->status = 'survey';
            $locked->verified_by = $actor->id;
            $locked->save();

            return $locked;
        });
    }

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function approveBranch(User $actor, Branch $branch, bool $purpleVerified = false): Branch
    {
        $this->assertOwnerActor($actor);

        return DB::transaction(function () use ($actor, $branch, $purpleVerified): Branch {
            /** @var Branch $locked */
            $locked = Branch::query()
                ->lockForUpdate()
                ->findOrFail($branch->id);

            if (! in_array($locked->status, ['pending', 'survey'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya cabang berstatus menunggu atau survei yang dapat disetujui.',
                ]);
            }

            if ($locked->mentor_id !== null) {
                $mentorProfile = MentorProfile::query()
                    ->lockForUpdate()
                    ->find($locked->mentor_id);

                $mentorUser = $mentorProfile instanceof MentorProfile
                    ? User::query()->find($mentorProfile->user_id)
                    : null;

                if (
                    ! $mentorProfile instanceof MentorProfile
                    || $mentorProfile->status !== 'approved'
                    || ! $mentorUser instanceof User
                    || $mentorUser->isBlocked()
                ) {
                    throw ValidationException::withMessages([
                        'branch' => 'Mentor pemilik cabang harus berstatus disetujui dan akunnya aktif sebelum cabang disetujui.',
                    ]);
                }
            }

            $locked->status = 'approved';
            $locked->rejection_reason = null;
            $locked->verified_by = $actor->id;

            if ($purpleVerified && $locked->purple_verified_at === null) {
                $locked->purple_verified_at = now();
            }

            $locked->save();

            return $locked;
        });
    }

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function verifyBranchPurple(User $actor, Branch $branch): Branch
    {
        $this->assertOwnerActor($actor);

        return DB::transaction(function () use ($actor, $branch): Branch {
            /** @var Branch $locked */
            $locked = Branch::query()
                ->lockForUpdate()
                ->findOrFail($branch->id);

            if ($locked->status !== 'approved') {
                throw ValidationException::withMessages([
                    'status' => 'Verifikasi ungu hanya dapat diberikan pada cabang yang sudah disetujui.',
                ]);
            }

            if ($locked->purple_verified_at !== null) {
                throw ValidationException::withMessages([
                    'purple_verified_at' => 'Cabang ini sudah memiliki verifikasi ungu.',
                ]);
            }

            $locked->purple_verified_at = now();
            $locked->verified_by = $actor->id;
            $locked->save();

            return $locked;
        });
    }

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function rejectBranch(User $actor, Branch $branch, string $reason): Branch
    {
        $this->assertOwnerActor($actor);
        $cleanReason = $this->requireReason($reason, 'Alasan penolakan cabang wajib diisi.');

        return DB::transaction(function () use ($actor, $branch, $cleanReason): Branch {
            /** @var Branch $locked */
            $locked = Branch::query()
                ->lockForUpdate()
                ->findOrFail($branch->id);

            if (! in_array($locked->status, ['pending', 'survey'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya cabang berstatus menunggu atau survei yang dapat ditolak.',
                ]);
            }

            $locked->status = 'rejected';
            $locked->rejection_reason = $cleanReason;
            $locked->purple_verified_at = null;
            $locked->verified_by = $actor->id;
            $locked->save();

            return $locked;
        });
    }

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function revokeBranch(User $actor, Branch $branch, string $reason): Branch
    {
        $this->assertOwnerActor($actor);
        $cleanReason = $this->requireReason($reason, 'Alasan pencabutan cabang wajib diisi.');

        return DB::transaction(function () use ($actor, $branch, $cleanReason): Branch {
            /** @var Branch $locked */
            $locked = Branch::query()
                ->lockForUpdate()
                ->findOrFail($branch->id);

            if ($locked->is_central) {
                throw ValidationException::withMessages([
                    'branch' => 'Cabang pusat tidak dapat dicabut.',
                ]);
            }

            if ($locked->status !== 'approved') {
                throw ValidationException::withMessages([
                    'status' => 'Hanya cabang berstatus disetujui yang dapat dicabut.',
                ]);
            }

            $locked->status = 'revoked';
            $locked->rejection_reason = $cleanReason;
            $locked->purple_verified_at = null;
            $locked->verified_by = $actor->id;
            $locked->save();

            BranchClass::query()
                ->where('branch_id', $locked->id)
                ->whereIn('status', ['pending', 'approved'])
                ->update([
                    'status' => 'closed',
                    'rejection_reason' => 'Cabang dicabut: '.$cleanReason,
                    'approved_by' => $actor->id,
                ]);

            return $locked;
        });
    }

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function approveBranchClass(User $actor, BranchClass $branchClass): BranchClass
    {
        $this->assertOwnerActor($actor);

        return DB::transaction(function () use ($actor, $branchClass): BranchClass {
            /** @var BranchClass $locked */
            $locked = BranchClass::query()
                ->lockForUpdate()
                ->findOrFail($branchClass->id);

            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => 'Hanya kelas reguler berstatus menunggu yang dapat disetujui.',
                ]);
            }

            $branch = Branch::query()
                ->lockForUpdate()
                ->find($locked->branch_id);

            if (! $branch instanceof Branch || $branch->status !== 'approved') {
                throw ValidationException::withMessages([
                    'branch' => 'Cabang induk harus berstatus disetujui sebelum kelas dapat disetujui.',
                ]);
            }

            if ($locked->seat_capacity < 1 || $locked->seat_capacity > $branch->capacity) {
                throw ValidationException::withMessages([
                    'seat_capacity' => 'Kapasitas kursi kelas harus antara 1 hingga kapasitas maksimal cabang ('.$branch->capacity.').',
                ]);
            }

            $locked->status = 'approved';
            $locked->rejection_reason = null;
            $locked->approved_by = $actor->id;
            $locked->approved_at = now();
            $locked->save();

            return $locked;
        });
    }

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function rejectBranchClass(User $actor, BranchClass $branchClass, string $reason): BranchClass
    {
        $this->assertOwnerActor($actor);
        $cleanReason = $this->requireReason($reason, 'Alasan penolakan kelas wajib diisi.');

        return DB::transaction(function () use ($actor, $branchClass, $cleanReason): BranchClass {
            /** @var BranchClass $locked */
            $locked = BranchClass::query()
                ->lockForUpdate()
                ->findOrFail($branchClass->id);

            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => 'Hanya kelas reguler berstatus menunggu yang dapat ditolak.',
                ]);
            }

            $locked->status = 'rejected';
            $locked->rejection_reason = $cleanReason;
            $locked->approved_by = $actor->id;
            $locked->approved_at = null;
            $locked->save();

            return $locked;
        });
    }

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function closeBranchClass(User $actor, BranchClass $branchClass): BranchClass
    {
        $this->assertOwnerActor($actor);

        return DB::transaction(function () use ($actor, $branchClass): BranchClass {
            /** @var BranchClass $locked */
            $locked = BranchClass::query()
                ->lockForUpdate()
                ->findOrFail($branchClass->id);

            if (! in_array($locked->status, ['pending', 'approved'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya kelas berstatus menunggu atau disetujui yang dapat ditutup.',
                ]);
            }

            $locked->status = 'closed';
            $locked->approved_by = $actor->id;
            $locked->save();

            return $locked;
        });
    }

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function approveAffiliate(User $actor, Affiliate $affiliate, bool $confirmDuplicate = false): Affiliate
    {
        $this->assertOwnerActor($actor);

        return DB::transaction(function () use ($actor, $affiliate, $confirmDuplicate): Affiliate {
            /** @var Affiliate $locked */
            $locked = Affiliate::query()
                ->lockForUpdate()
                ->findOrFail($affiliate->id);

            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => 'Hanya pengajuan afiliator berstatus menunggu yang dapat disetujui.',
                ]);
            }

            $user = User::query()
                ->lockForUpdate()
                ->find($locked->user_id);

            if (! $user instanceof User || $user->isBlocked()) {
                throw ValidationException::withMessages([
                    'user' => 'Akun pengguna tidak ditemukan atau sedang diblokir.',
                ]);
            }

            if ($locked->duplicate_account_flag && ! $confirmDuplicate) {
                throw ValidationException::withMessages([
                    'confirm_duplicate' => 'Rekening mirip dengan afiliator lain. Centang konfirmasi pemeriksaan manual terlebih dahulu.',
                ]);
            }

            $locked->status = 'approved';
            $locked->rejection_reason = null;
            $locked->verified_by = $actor->id;
            $locked->verified_at = now();
            $locked->save();

            $user->assignRole('afiliator');

            return $locked;
        });
    }

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function rejectAffiliate(User $actor, Affiliate $affiliate, string $reason): Affiliate
    {
        $this->assertOwnerActor($actor);
        $cleanReason = $this->requireReason($reason, 'Alasan penolakan afiliator wajib diisi.');

        return DB::transaction(function () use ($actor, $affiliate, $cleanReason): Affiliate {
            /** @var Affiliate $locked */
            $locked = Affiliate::query()
                ->lockForUpdate()
                ->findOrFail($affiliate->id);

            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => 'Hanya pengajuan afiliator berstatus menunggu yang dapat ditolak.',
                ]);
            }

            $locked->status = 'rejected';
            $locked->rejection_reason = $cleanReason;
            $locked->verified_by = $actor->id;
            $locked->verified_at = now();
            $locked->save();

            return $locked;
        });
    }

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function blockAffiliate(User $actor, Affiliate $affiliate, string $reason): Affiliate
    {
        $this->assertOwnerActor($actor);
        $cleanReason = $this->requireReason($reason, 'Alasan pemblokiran afiliator wajib diisi.');

        return DB::transaction(function () use ($actor, $affiliate, $cleanReason): Affiliate {
            /** @var Affiliate $locked */
            $locked = Affiliate::query()
                ->lockForUpdate()
                ->findOrFail($affiliate->id);

            if (! in_array($locked->status, ['pending', 'approved'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya afiliator berstatus menunggu atau disetujui yang dapat diblokir.',
                ]);
            }

            $locked->status = 'blocked';
            $locked->rejection_reason = $cleanReason;
            $locked->verified_by = $actor->id;
            $locked->verified_at = now();
            $locked->save();

            return $locked;
        });
    }

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function unblockAffiliate(User $actor, Affiliate $affiliate): Affiliate
    {
        $this->assertOwnerActor($actor);

        return DB::transaction(function () use ($actor, $affiliate): Affiliate {
            /** @var Affiliate $locked */
            $locked = Affiliate::query()
                ->lockForUpdate()
                ->findOrFail($affiliate->id);

            if ($locked->status !== 'blocked') {
                throw ValidationException::withMessages([
                    'status' => 'Hanya afiliator berstatus diblokir yang dapat diaktifkan kembali.',
                ]);
            }

            $user = User::query()
                ->lockForUpdate()
                ->find($locked->user_id);

            if (! $user instanceof User || $user->isBlocked()) {
                throw ValidationException::withMessages([
                    'user' => 'Akun pengguna tidak ditemukan atau sedang diblokir.',
                ]);
            }

            $locked->status = 'approved';
            $locked->rejection_reason = null;
            $locked->verified_by = $actor->id;
            $locked->verified_at = now();
            $locked->save();

            $user->assignRole('afiliator');

            return $locked;
        });
    }

    /**
     * @throws AuthorizationException
     */
    private function assertOwnerActor(User $actor): void
    {
        if ($actor->isBlocked() || ! $actor->hasRole('pemilik')) {
            throw new AuthorizationException('Hanya pemilik aktif yang dapat melakukan verifikasi ini.');
        }
    }

    /**
     * @throws ValidationException
     */
    private function requireReason(string $reason, string $message): string
    {
        $cleanReason = trim($reason);

        if ($cleanReason === '') {
            throw ValidationException::withMessages([
                'rejection_reason' => $message,
            ]);
        }

        return $cleanReason;
    }
}
