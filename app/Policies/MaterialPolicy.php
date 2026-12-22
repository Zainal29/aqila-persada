<?php

namespace App\Policies;

use App\Enums\InvoiceStatus;
use App\Models\Material;
use App\Models\Order;
use App\Models\User;

class MaterialPolicy
{
    public function viewAny(User $user): bool
    {
        return ! $user->isBlocked();
    }

    public function view(User $user, Material $material): bool
    {
        if ($user->isBlocked()) {
            return false;
        }

        if ($user->hasAnyRole(['pemilik', 'staf_jaga', 'staf_konten'])) {
            return true;
        }

        if (! $material->is_published) {
            return false;
        }

        return Order::query()
            ->where('student_id', $user->id)
            ->whereHas('latestInvoice', fn ($query) => $query->where('status', InvoiceStatus::Paid->value))
            ->when(
                $material->package_id !== null,
                fn ($query) => $query->where('package_id', $material->package_id),
                fn ($query) => $query->where('grade_level', $material->grade_level),
            )
            ->exists();
    }

    public function create(User $user): bool
    {
        return ! $user->isBlocked()
            && $user->hasAnyRole(['pemilik', 'staf_konten']);
    }

    public function update(User $user, Material $material): bool
    {
        return ! $user->isBlocked()
            && $user->hasAnyRole(['pemilik', 'staf_konten']);
    }

    public function delete(User $user, Material $material): bool
    {
        return ! $user->isBlocked()
            && $user->hasRole('pemilik');
    }
}
