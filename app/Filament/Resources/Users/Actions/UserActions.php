<?php

namespace App\Filament\Resources\Users\Actions;

use App\Models\User;
use App\Services\AdminSystemService;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class UserActions
{
    /**
     * @return list<Action>
     */
    public static function all(): array
    {
        return [
            self::syncRoles(),
            self::block(),
            self::unblock(),
        ];
    }

    public static function syncRoles(): Action
    {
        return Action::make('syncRoles')
            ->label('Atur Peran')
            ->icon(Heroicon::OutlinedShieldCheck)
            ->color('info')
            ->modalHeading('Atur Peran Pengguna')
            ->fillForm(fn (User $record): array => [
                'roles' => array_values($record->getRoleNames()->all()),
            ])
            ->schema([
                CheckboxList::make('roles')
                    ->label('Peran')
                    ->options(fn (): array => Role::query()
                        ->orderBy('name')
                        ->pluck('name', 'name')
                        ->all())
                    ->required()
                    ->columns(2),
            ])
            ->visible(fn (): bool => self::isOwner())
            ->action(function (User $record, array $data): void {
                $actor = self::currentUser();

                if (! $actor instanceof User) {
                    self::notifyError('Gagal Mengubah Peran', 'Sesi pengguna tidak valid.');

                    return;
                }

                $roles = isset($data['roles']) && is_array($data['roles']) ? array_values($data['roles']) : [];

                try {
                    app(AdminSystemService::class)->syncUserRoles($actor, $record, $roles);
                    $record->refresh()->unsetRelation('roles');
                } catch (AuthorizationException|ValidationException $exception) {
                    self::notifyError('Gagal Mengubah Peran', self::extractErrorMessage($exception));

                    return;
                }

                Notification::make()
                    ->title('Peran Pengguna Diperbarui')
                    ->body('Perubahan peran berhasil dicatat ke log aktivitas.')
                    ->success()
                    ->send();
            });
    }

    public static function block(): Action
    {
        return Action::make('block')
            ->label('Blokir Akun')
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('danger')
            ->modalHeading('Blokir Akun Pengguna')
            ->schema([
                Textarea::make('reason')
                    ->label('Alasan Pemblokiran')
                    ->required()
                    ->maxLength(500)
                    ->rows(3),
            ])
            ->visible(fn (User $record): bool => self::isOwner() && ! $record->isBlocked() && $record->id !== self::currentUser()?->id)
            ->action(function (User $record, array $data): void {
                $actor = self::currentUser();

                if (! $actor instanceof User) {
                    self::notifyError('Gagal Memblokir Akun', 'Sesi pengguna tidak valid.');

                    return;
                }

                try {
                    app(AdminSystemService::class)->blockUser($actor, $record, (string) ($data['reason'] ?? ''));
                    $record->refresh();
                } catch (AuthorizationException|ValidationException $exception) {
                    self::notifyError('Gagal Memblokir Akun', self::extractErrorMessage($exception));

                    return;
                }

                Notification::make()
                    ->title('Akun Diblokir')
                    ->body('Status pemblokiran dicatat ke log aktivitas.')
                    ->success()
                    ->send();
            });
    }

    public static function unblock(): Action
    {
        return Action::make('unblock')
            ->label('Buka Blokir')
            ->icon(Heroicon::OutlinedLockOpen)
            ->color('success')
            ->modalHeading('Buka Blokir Akun Pengguna')
            ->schema([
                Toggle::make('reset_unpaid_fail_count')
                    ->label('Reset hitungan gagal bayar ke 0')
                    ->default(true),
            ])
            ->visible(fn (User $record): bool => self::isOwner() && $record->isBlocked())
            ->action(function (User $record, array $data): void {
                $actor = self::currentUser();

                if (! $actor instanceof User) {
                    self::notifyError('Gagal Membuka Blokir', 'Sesi pengguna tidak valid.');

                    return;
                }

                try {
                    app(AdminSystemService::class)->unblockUser(
                        $actor,
                        $record,
                        (bool) ($data['reset_unpaid_fail_count'] ?? true),
                    );
                    $record->refresh();
                } catch (AuthorizationException|ValidationException $exception) {
                    self::notifyError('Gagal Membuka Blokir', self::extractErrorMessage($exception));

                    return;
                }

                Notification::make()
                    ->title('Blokir Akun Dibuka')
                    ->body('Pengguna dapat kembali mengakses layanan.')
                    ->success()
                    ->send();
            });
    }

    private static function currentUser(): ?User
    {
        $user = Filament::auth()->user();

        return $user instanceof User ? $user : null;
    }

    private static function isOwner(): bool
    {
        $user = self::currentUser();

        return $user instanceof User && ! $user->isBlocked() && $user->hasRole('pemilik');
    }

    private static function extractErrorMessage(AuthorizationException|ValidationException $exception): string
    {
        if ($exception instanceof AuthorizationException) {
            return $exception->getMessage();
        }

        $messages = [];

        foreach ($exception->errors() as $fieldMessages) {
            foreach ($fieldMessages as $message) {
                $messages[] = $message;
            }
        }

        return $messages !== [] ? implode(' ', $messages) : 'Validasi gagal.';
    }

    private static function notifyError(string $title, string $body): void
    {
        Notification::make()
            ->title($title)
            ->body($body)
            ->danger()
            ->send();
    }
}
