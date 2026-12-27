<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class AdminSystemService
{
    /**
     * Blokir akun pengguna beserta catatan audit log.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function blockUser(User $actor, User $target, string $reason): User
    {
        $this->assertOwner($actor);

        if ($actor->id === $target->id) {
            throw ValidationException::withMessages([
                'user' => 'Anda tidak dapat memblokir akun Anda sendiri.',
            ]);
        }

        $cleanReason = trim($reason);

        if ($cleanReason === '') {
            throw ValidationException::withMessages([
                'reason' => 'Alasan pemblokiran wajib diisi.',
            ]);
        }

        if (mb_strlen($cleanReason) > 500) {
            throw ValidationException::withMessages([
                'reason' => 'Alasan pemblokiran maksimal 500 karakter.',
            ]);
        }

        return DB::transaction(function () use ($actor, $target, $cleanReason): User {
            $locked = User::query()
                ->whereKey($target->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->isBlocked()) {
                throw ValidationException::withMessages([
                    'user' => 'Akun pengguna ini sudah dalam status diblokir.',
                ]);
            }

            $oldValues = [
                'blocked_at' => $locked->blocked_at?->toIso8601String(),
                'blocked_reason' => $locked->blocked_reason,
            ];

            $locked->blocked_at = now();
            $locked->blocked_reason = $cleanReason;
            $locked->save();

            $this->recordLog($actor, 'user.blocked', $locked, $oldValues, [
                'blocked_at' => $locked->blocked_at->toIso8601String(),
                'blocked_reason' => $locked->blocked_reason,
            ]);

            return $locked;
        });
    }

    /**
     * Buka blokir akun pengguna beserta opsi reset hitungan gagal bayar.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function unblockUser(User $actor, User $target, bool $resetUnpaidFailCount = true): User
    {
        $this->assertOwner($actor);

        return DB::transaction(function () use ($actor, $target, $resetUnpaidFailCount): User {
            $locked = User::query()
                ->whereKey($target->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->isBlocked()) {
                throw ValidationException::withMessages([
                    'user' => 'Akun pengguna ini tidak sedang diblokir.',
                ]);
            }

            $oldValues = [
                'blocked_at' => $locked->blocked_at?->toIso8601String(),
                'blocked_reason' => $locked->blocked_reason,
                'unpaid_fail_count' => $locked->unpaid_fail_count,
            ];

            $locked->blocked_at = null;
            $locked->blocked_reason = null;

            if ($resetUnpaidFailCount) {
                $locked->unpaid_fail_count = 0;
            }

            $locked->save();

            $this->recordLog($actor, 'user.unblocked', $locked, $oldValues, [
                'blocked_at' => null,
                'blocked_reason' => null,
                'unpaid_fail_count' => $locked->unpaid_fail_count,
            ]);

            return $locked;
        });
    }

    /**
     * Perbarui peran Spatie pengguna dengan perlindungan anti-lockout Pemilik.
     *
     * @param  array<int, mixed>  $roleNames
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function syncUserRoles(User $actor, User $target, array $roleNames): User
    {
        $this->assertOwner($actor);

        $cleanRoles = [];

        foreach ($roleNames as $roleName) {
            if (! is_string($roleName)) {
                continue;
            }

            $trimmed = trim($roleName);

            if ($trimmed !== '' && ! in_array($trimmed, $cleanRoles, true)) {
                $cleanRoles[] = $trimmed;
            }
        }

        if ($cleanRoles === []) {
            throw ValidationException::withMessages([
                'roles' => 'Pilih minimal satu peran untuk pengguna.',
            ]);
        }

        /** @var list<string> $validRoles */
        $validRoles = Role::query()
            ->pluck('name')
            ->filter(fn (mixed $name): bool => is_string($name))
            ->values()
            ->all();

        foreach ($cleanRoles as $role) {
            if (! in_array($role, $validRoles, true)) {
                throw ValidationException::withMessages([
                    'roles' => 'Peran '.$role.' tidak terdaftar di sistem.',
                ]);
            }
        }

        if ($actor->id === $target->id && ! in_array('pemilik', $cleanRoles, true)) {
            throw ValidationException::withMessages([
                'roles' => 'Anda tidak dapat mencabut peran Pemilik dari akun Anda sendiri.',
            ]);
        }

        return DB::transaction(function () use ($actor, $target, $cleanRoles): User {
            $locked = User::query()
                ->whereKey($target->id)
                ->lockForUpdate()
                ->firstOrFail();

            $oldRoles = array_values($locked->getRoleNames()->all());
            $locked->syncRoles($cleanRoles);
            $locked->unsetRelation('roles');
            $newRoles = array_values($locked->getRoleNames()->all());

            $this->recordLog($actor, 'user.roles_synced', $locked, [
                'roles' => $oldRoles,
            ], [
                'roles' => $newRoles,
            ]);

            return $locked;
        });
    }

    /**
     * @param  array<string, mixed>  $oldValues
     * @param  array<string, mixed>  $newValues
     */
    private function recordLog(User $actor, string $action, User $subject, array $oldValues, array $newValues): void
    {
        $request = app()->bound('request') ? app('request') : null;
        $ipAddress = $request instanceof Request ? $request->ip() : null;

        ActivityLog::query()->create([
            'actor_id' => $actor->id,
            'action' => $action,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->id,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => $ipAddress,
            'created_at' => now(),
        ]);
    }

    /**
     * @throws AuthorizationException
     */
    private function assertOwner(User $actor): void
    {
        if ($actor->isBlocked() || ! $actor->hasRole('pemilik')) {
            throw new AuthorizationException('Hanya Pemilik aktif yang berhak mengubah akun dan peran pengguna.');
        }
    }
}
