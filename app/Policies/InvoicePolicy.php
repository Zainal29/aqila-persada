<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;

class InvoicePolicy
{
    public function viewAny(User $user): bool
    {
        return ! $user->isBlocked()
            && $user->hasAnyRole(['pemilik', 'staf_jaga', 'siswa']);
    }

    public function view(User $user, Invoice $invoice): bool
    {
        if ($user->isBlocked()) {
            return false;
        }

        return $invoice->student_id === $user->id
            || $user->hasAnyRole(['pemilik', 'staf_jaga']);
    }

    public function create(User $user): bool
    {
        return ! $user->isBlocked();
    }

    public function update(User $user, Invoice $invoice): bool
    {
        return ! $user->isBlocked()
            && $user->hasAnyRole(['pemilik', 'staf_jaga']);
    }

    public function delete(User $user, Invoice $invoice): bool
    {
        return ! $user->isBlocked()
            && $user->hasRole('pemilik');
    }

    public function restore(User $user, Invoice $invoice): bool
    {
        return ! $user->isBlocked()
            && $user->hasRole('pemilik');
    }

    public function forceDelete(User $user, Invoice $invoice): bool
    {
        return false;
    }
}
