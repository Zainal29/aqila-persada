<?php

namespace App\Filament\Concerns;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;

trait HasPanelRoleAccess
{
    /**
     * @param  list<string>  $roles
     */
    protected static function currentUserHasAnyRole(array $roles): bool
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User || $user->isBlocked()) {
            return false;
        }

        if (! method_exists($user, 'hasAnyRole')) {
            return false;
        }

        return (bool) $user->hasAnyRole($roles);
    }

    /**
     * @return list<string>
     */
    protected static function viewRoles(): array
    {
        return ['pemilik'];
    }

    /**
     * @return list<string>
     */
    protected static function manageRoles(): array
    {
        return ['pemilik'];
    }

    public static function canViewAny(): bool
    {
        return static::currentUserHasAnyRole(static::viewRoles());
    }

    public static function canView(Model $record): bool
    {
        return static::currentUserHasAnyRole(static::viewRoles());
    }

    public static function canCreate(): bool
    {
        return static::currentUserHasAnyRole(static::manageRoles());
    }

    public static function canEdit(Model $record): bool
    {
        return static::currentUserHasAnyRole(static::manageRoles());
    }

    public static function canDelete(Model $record): bool
    {
        return static::currentUserHasAnyRole(static::manageRoles());
    }

    public static function canDeleteAny(): bool
    {
        return static::currentUserHasAnyRole(static::manageRoles());
    }
}
