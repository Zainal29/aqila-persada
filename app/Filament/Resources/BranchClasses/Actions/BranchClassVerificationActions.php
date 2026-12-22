<?php

namespace App\Filament\Resources\BranchClasses\Actions;

use App\Models\BranchClass;
use App\Models\User;
use App\Services\AdminVerificationService;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

class BranchClassVerificationActions
{
    /**
     * @return list<Action>
     */
    public static function all(): array
    {
        return [
            self::approve(),
            self::reject(),
            self::close(),
        ];
    }

    public static function approve(): Action
    {
        return Action::make('approve')
            ->label('Setujui Kelas')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->requiresConfirmation()
            ->modalHeading('Setujui Kelas Reguler')
            ->modalDescription('Kelas akan dibuka untuk pemesanan siswa sesuai kapasitas kursi yang ditentukan.')
            ->visible(fn (BranchClass $record): bool => self::isOwner() && $record->status === 'pending')
            ->action(function (BranchClass $record): void {
                $actor = self::currentUser();

                if (! $actor instanceof User) {
                    self::notifyError('Gagal Menyetujui Kelas', 'Sesi pengguna tidak valid.');

                    return;
                }

                try {
                    app(AdminVerificationService::class)->approveBranchClass($actor, $record);
                    $record->refresh();
                } catch (AuthorizationException|ValidationException $exception) {
                    self::notifyError('Gagal Menyetujui Kelas', self::extractErrorMessage($exception));

                    return;
                }

                Notification::make()
                    ->title('Kelas Disetujui')
                    ->body('Kelas reguler berhasil disetujui dan siap dipesan.')
                    ->success()
                    ->send();
            });
    }

    public static function reject(): Action
    {
        return Action::make('reject')
            ->label('Tolak Kelas')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->modalHeading('Tolak Pengajuan Kelas Reguler')
            ->schema([
                Textarea::make('rejection_reason')
                    ->label('Alasan Penolakan')
                    ->required()
                    ->maxLength(1000)
                    ->rows(3),
            ])
            ->visible(fn (BranchClass $record): bool => self::isOwner() && $record->status === 'pending')
            ->action(function (BranchClass $record, array $data): void {
                $actor = self::currentUser();

                if (! $actor instanceof User) {
                    self::notifyError('Gagal Menolak Kelas', 'Sesi pengguna tidak valid.');

                    return;
                }

                try {
                    app(AdminVerificationService::class)->rejectBranchClass(
                        $actor,
                        $record,
                        (string) ($data['rejection_reason'] ?? ''),
                    );
                    $record->refresh();
                } catch (AuthorizationException|ValidationException $exception) {
                    self::notifyError('Gagal Menolak Kelas', self::extractErrorMessage($exception));

                    return;
                }

                Notification::make()
                    ->title('Kelas Ditolak')
                    ->body('Status kelas reguler telah diperbarui menjadi ditolak.')
                    ->success()
                    ->send();
            });
    }

    public static function close(): Action
    {
        return Action::make('close')
            ->label('Tutup Kelas')
            ->icon(Heroicon::OutlinedLockClosed)
            ->color('gray')
            ->requiresConfirmation()
            ->modalHeading('Tutup Kelas Reguler')
            ->modalDescription('Kelas tidak lagi dapat menerima pemesanan baru setelah ditutup.')
            ->visible(fn (BranchClass $record): bool => self::isOwner() && in_array($record->status, ['pending', 'approved'], true))
            ->action(function (BranchClass $record): void {
                $actor = self::currentUser();

                if (! $actor instanceof User) {
                    self::notifyError('Gagal Menutup Kelas', 'Sesi pengguna tidak valid.');

                    return;
                }

                try {
                    app(AdminVerificationService::class)->closeBranchClass($actor, $record);
                    $record->refresh();
                } catch (AuthorizationException|ValidationException $exception) {
                    self::notifyError('Gagal Menutup Kelas', self::extractErrorMessage($exception));

                    return;
                }

                Notification::make()
                    ->title('Kelas Ditutup')
                    ->body('Status kelas reguler berhasil diubah menjadi ditutup.')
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
