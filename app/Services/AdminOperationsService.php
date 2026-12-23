<?php

namespace App\Services;

use App\Models\ClassSession;
use App\Models\Complaint;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminOperationsService
{
    /**
     * Mulai peninjauan keluhan (open -> reviewing).
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function startReview(User $actor, Complaint $complaint): Complaint
    {
        $this->assertOperationalStaff($actor);

        return DB::transaction(function () use ($actor, $complaint): Complaint {
            $locked = Complaint::query()
                ->whereKey($complaint->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'open') {
                throw ValidationException::withMessages([
                    'status' => 'Hanya keluhan berstatus baru yang dapat mulai ditinjau.',
                ]);
            }

            $locked->status = 'reviewing';
            $locked->handled_by = $actor->id;
            $locked->save();

            return $locked;
        });
    }

    /**
     * Selesaikan keluhan dengan tindakan reschedule, manual_admin_support, atau dismissed.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function resolveComplaint(
        User $actor,
        Complaint $complaint,
        string $resolutionAction,
        string $adminNote,
        ?CarbonInterface $newScheduledAt = null,
    ): Complaint {
        $this->assertOperationalStaff($actor);

        if (! in_array($resolutionAction, ['reschedule', 'manual_admin_support', 'dismissed'], true)) {
            throw ValidationException::withMessages([
                'resolution_action' => 'Tindakan penyelesaian tidak valid.',
            ]);
        }

        $cleanNote = trim($adminNote);

        if ($cleanNote === '') {
            throw ValidationException::withMessages([
                'admin_note' => 'Catatan Admin Pusat wajib diisi.',
            ]);
        }

        if (mb_strlen($cleanNote) > 2000) {
            throw ValidationException::withMessages([
                'admin_note' => 'Catatan Admin Pusat maksimal 2.000 karakter.',
            ]);
        }

        return DB::transaction(function () use ($actor, $complaint, $resolutionAction, $cleanNote, $newScheduledAt): Complaint {
            $locked = Complaint::query()
                ->whereKey($complaint->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($locked->status, ['open', 'reviewing'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Keluhan ini sudah selesai ditangani.',
                ]);
            }

            if ($resolutionAction === 'reschedule') {
                if ($locked->class_session_id === null) {
                    throw ValidationException::withMessages([
                        'resolution_action' => 'Penjadwalan ulang membutuhkan sesi kelas yang tertaut pada keluhan.',
                    ]);
                }

                if (! $newScheduledAt instanceof CarbonInterface || $newScheduledAt->lessThanOrEqualTo(now())) {
                    throw ValidationException::withMessages([
                        'scheduled_at' => 'Jadwal baru harus berada di masa depan.',
                    ]);
                }

                $lockedSession = ClassSession::query()
                    ->whereKey($locked->class_session_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($lockedSession->order_id !== $locked->order_id) {
                    throw ValidationException::withMessages([
                        'class_session_id' => 'Sesi yang tertaut tidak cocok dengan pesanan keluhan.',
                    ]);
                }

                if (! in_array($lockedSession->status, ['scheduled', 'rescheduled', 'cancelled'], true)) {
                    throw ValidationException::withMessages([
                        'session' => 'Sesi yang sudah berjalan atau selesai tidak dapat dijadwalkan ulang.',
                    ]);
                }

                $existingNote = trim((string) ($lockedSession->attendance_note ?? ''));
                $adminLine = 'Dijadwalkan ulang oleh Admin Pusat: '.$cleanNote;

                $lockedSession->scheduled_at = $newScheduledAt;
                $lockedSession->status = 'rescheduled';
                $lockedSession->mentor_response = 'pending';
                $lockedSession->attendance_note = $existingNote !== '' ? $existingNote."\n".$adminLine : $adminLine;
                $lockedSession->save();
            }

            $locked->status = 'resolved';
            $locked->resolution_action = $resolutionAction;
            $locked->admin_note = $cleanNote;
            $locked->handled_by = $actor->id;
            $locked->resolved_at = now();
            $locked->save();

            return $locked;
        });
    }

    /**
     * @throws AuthorizationException
     */
    private function assertOperationalStaff(User $actor): void
    {
        if ($actor->isBlocked() || ! $actor->hasAnyRole(['pemilik', 'staf_jaga'])) {
            throw new AuthorizationException('Hanya Pemilik atau Staf Jaga yang berhak menangani keluhan ini.');
        }
    }
}
