<?php

namespace App\Filament\Resources\MentorProfiles\Actions;

use App\Models\MentorProfile;
use App\Models\User;
use App\Services\AdminVerificationService;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

class MentorVerificationActions
{
    /**
     * @return list<Action>
     */
    public static function all(): array
    {
        return [
            self::approve(),
            self::reject(),
        ];
    }

    public static function approve(): Action
    {
        return Action::make('approve')
            ->label('Setujui Mentor')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->requiresConfirmation()
            ->modalHeading('Setujui Pengajuan Mentor')
            ->modalDescription('Akun pengguna akan otomatis diberi peran mentor dan dapat mulai menerima penugasan maupun mengajukan cabang mandiri.')
            ->visible(fn (MentorProfile $record): bool => self::isOwner() && $record->status === 'pending')
            ->action(function (MentorProfile $record): void {
                $actor = self::currentUser();

                if (! $actor instanceof User) {
                    self::notifyError('Gagal Menyetujui Mentor', 'Sesi pengguna tidak valid.');

                    return;
                }

                try {
                    app(AdminVerificationService::class)->approveMentor($actor, $record);
                    $record->refresh();
                } catch (AuthorizationException|ValidationException $exception) {
                    self::notifyError('Gagal Menyetujui Mentor', self::extractErrorMessage($exception));

                    return;
                }

                Notification::make()
                    ->title('Mentor Disetujui')
                    ->body('Pengajuan mentor berhasil disetujui dan peran mentor telah diberikan.')
                    ->success()
                    ->send();
            });
    }

    public static function reject(): Action
    {
        return Action::make('reject')
            ->label('Tolak Mentor')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->modalHeading('Tolak Pengajuan Mentor')
            ->schema([
                Textarea::make('rejection_reason')
                    ->label('Alasan Penolakan')
                    ->required()
                    ->maxLength(1000)
                    ->rows(3),
            ])
            ->visible(fn (MentorProfile $record): bool => self::isOwner() && $record->status === 'pending')
            ->action(function (MentorProfile $record, array $data): void {
                $actor = self::currentUser();

                if (! $actor instanceof User) {
                    self::notifyError('Gagal Menolak Mentor', 'Sesi pengguna tidak valid.');

                    return;
                }

                try {
                    app(AdminVerificationService::class)->rejectMentor(
                        $actor,
                        $record,
                        (string) ($data['rejection_reason'] ?? ''),
                    );
                    $record->refresh();
                } catch (AuthorizationException|ValidationException $exception) {
                    self::notifyError('Gagal Menolak Mentor', self::extractErrorMessage($exception));

                    return;
                }

                Notification::make()
                    ->title('Pengajuan Mentor Ditolak')
                    ->body('Status pengajuan mentor telah diperbarui menjadi ditolak.')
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
