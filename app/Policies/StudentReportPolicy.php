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

            if ($mentorProfile instanceof MentorProfile
                && $mentorProfile->status === 'approved'
                && $mentorProfile->id === $order->mentor_id) {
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
        if ($user->isBlocked()) {
            return false;
        }

        if ($user->hasRole('pemilik')) {
            return true;
        }

        if (! $user->hasRole('mentor')) {
            return false;
        }

        $mentorProfile = $user->mentorProfile;

        return $mentorProfile instanceof MentorProfile
            && $mentorProfile->status === 'approved';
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
