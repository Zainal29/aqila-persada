<?php

namespace App\Policies;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\MentorProfile;
use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return ! $user->isBlocked()
            && $user->hasAnyRole(['pemilik', 'staf_jaga', 'siswa', 'mentor']);
    }

    public function view(User $user, Order $order): bool
    {
        if ($user->isBlocked()) {
            return false;
        }

        return $order->student_id === $user->id
            || $user->hasAnyRole(['pemilik', 'staf_jaga'])
            || $this->isAssignedMentor($user, $order);
    }

    /**
     * Alamat lengkap siswa Privat (student_address, student_lat, student_lng) hanya boleh
     * dilihat oleh mentor setelah status tagihan terbaru menjadi paid.
     */
    public function viewPrivateAddress(User $user, Order $order): bool
    {
        if ($user->isBlocked()) {
            return false;
        }

        if ($order->student_id === $user->id || $user->hasAnyRole(['pemilik', 'staf_jaga'])) {
            return true;
        }

        if ($this->isAssignedMentor($user, $order)) {
            $order->loadMissing('latestInvoice');
            $latestInvoice = $order->latestInvoice;

            return $latestInvoice instanceof Invoice
                && $latestInvoice->status === InvoiceStatus::Paid;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return ! $user->isBlocked();
    }

    public function update(User $user, Order $order): bool
    {
        return ! $user->isBlocked()
            && $user->hasAnyRole(['pemilik', 'staf_jaga']);
    }

    public function delete(User $user, Order $order): bool
    {
        return ! $user->isBlocked()
            && $user->hasRole('pemilik');
    }

    public function restore(User $user, Order $order): bool
    {
        return ! $user->isBlocked()
            && $user->hasRole('pemilik');
    }

    public function forceDelete(User $user, Order $order): bool
    {
        return false;
    }

    private function isAssignedMentor(User $user, Order $order): bool
    {
        if ($order->mentor_id === null) {
            return false;
        }

        $mentorProfile = $user->mentorProfile;

        return $mentorProfile instanceof MentorProfile
            && $mentorProfile->status === 'approved'
            && $mentorProfile->id === $order->mentor_id;
    }
}
