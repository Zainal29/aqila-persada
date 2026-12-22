<?php

namespace App\Policies;

use App\Models\Complaint;
use App\Models\User;

class ComplaintPolicy
{
    public function viewAny(User $user): bool
    {
        return ! $user->isBlocked()
            && $user->hasAnyRole(['pemilik', 'staf_jaga', 'siswa']);
    }

    public function view(User $user, Complaint $complaint): bool
    {
        if ($user->isBlocked()) {
            return false;
        }

        return $complaint->user_id === $user->id
            || $user->hasAnyRole(['pemilik', 'staf_jaga']);
    }

    public function create(User $user): bool
    {
        return ! $user->isBlocked();
    }

    public function update(User $user, Complaint $complaint): bool
    {
        return ! $user->isBlocked()
            && $user->hasAnyRole(['pemilik', 'staf_jaga']);
    }

    public function delete(User $user, Complaint $complaint): bool
    {
        return ! $user->isBlocked()
            && $user->hasRole('pemilik');
    }
}
