<?php

namespace App\Filament\Resources\Affiliates\Actions;

use App\Models\Affiliate;
use App\Models\User;
use App\Services\AdminVerificationService;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

class AffiliateVerificationActions
{
    /**
     * @return list<Action>
     */
    public static function all(): array
    {
        return [
            self::approve(),
            self::reject(),
            self::block(),
            self::unblock(),
        ];
    }

    public static function approve(): Action
    {
        return Action::make('approve')
            ->label('Setujui Afiliator')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->modalHeading('Setujui Pengajuan Afiliator')
            ->modalDescription(fn (Affiliate $record): string => $record->duplicate_account_flag
                ? 'Perhatian: nomor rekening terdeteksi mirip dengan afiliator lain. Pastikan sudah diperiksa manual sebelum menyetujui.'
                : 'Akun pengguna akan otomatis diberi peran afiliator dan kode referralnya langsung aktif.')
            ->schema([
                Toggle::make('confirm_duplicate')
                    ->label('Saya sudah memeriksa rekening mirip ini secara manual')
                    ->helperText('Wajib dicentang karena rekening terdeteksi mirip dengan afiliator lain.')
                    ->visible(fn (Affiliate $record): bool => $record->duplicate_account_flag)
                    ->default(false),
            ])
            ->visible(fn (Affiliate $record): bool => self::isOwner() && $record->status === 'pending')
            ->action(function (Affiliate $record, array $data): void {
                $actor = self::currentUser();

                if (! $actor instanceof User) {
                    self::notifyError('Gagal Menyetujui Afiliator', 'Sesi pengguna tidak valid.');

                    return;
                }

                try {
                    app(AdminVerificationService::class)->approveAffiliate(
                        $actor,
                        $record,
                        (bool) ($data['confirm_duplicate'] ?? false),
                    );
                    $record->refresh();
                } catch (AuthorizationException|ValidationException $exception) {
                    self::notifyError('Gagal Menyetujui Afiliator', self::extractErrorMessage($exception));

                    return;
                }

                Notification::make()
                    ->title('Afiliator Disetujui')
                    ->body('Pengajuan afiliator berhasil disetujui dan peran afiliator telah diberikan.')
                    ->success()
                    ->send();
            });
    }

    public static function reject(): Action
    {
        return Action::make('reject')
            ->label('Tolak Afiliator')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->modalHeading('Tolak Pengajuan Afiliator')
            ->schema([
                Textarea::make('rejection_reason')
                    ->label('Alasan Penolakan')
                    ->required()
                    ->maxLength(1000)
                    ->rows(3),
            ])
            ->visible(fn (Affiliate $record): bool => self::isOwner() && $record->status === 'pending')
            ->action(function (Affiliate $record, array $data): void {
                $actor = self::currentUser();

                if (! $actor instanceof User) {
                    self::notifyError('Gagal Menolak Afiliator', 'Sesi pengguna tidak valid.');

                    return;
                }

                try {
                    app(AdminVerificationService::class)->rejectAffiliate(
                        $actor,
                        $record,
                        (string) ($data['rejection_reason'] ?? ''),
                    );
                    $record->refresh();
                } catch (AuthorizationException|ValidationException $exception) {
                    self::notifyError('Gagal Menolak Afiliator', self::extractErrorMessage($exception));

                    return;
                }

                Notification::make()
                    ->title('Pengajuan Afiliator Ditolak')
                    ->body('Status pengajuan afiliator telah diubah menjadi ditolak.')
                    ->success()
                    ->send();
            });
    }

    public static function block(): Action
    {
        return Action::make('block')
            ->label('Blokir Afiliator')
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('danger')
            ->modalHeading('Blokir Akun Afiliator')
            ->modalDescription('Kode referral afiliator ini tidak akan dapat digunakan selama status diblokir.')
            ->schema([
                Textarea::make('rejection_reason')
                    ->label('Alasan Pemblokiran')
                    ->required()
                    ->maxLength(1000)
                    ->rows(3),
            ])
            ->visible(fn (Affiliate $record): bool => self::isOwner() && in_array($record->status, ['pending', 'approved'], true))
            ->action(function (Affiliate $record, array $data): void {
                $actor = self::currentUser();

                if (! $actor instanceof User) {
                    self::notifyError('Gagal Memblokir Afiliator', 'Sesi pengguna tidak valid.');

                    return;
                }

                try {
                    app(AdminVerificationService::class)->blockAffiliate(
                        $actor,
                        $record,
                        (string) ($data['rejection_reason'] ?? ''),
                    );
                    $record->refresh();
                } catch (AuthorizationException|ValidationException $exception) {
                    self::notifyError('Gagal Memblokir Afiliator', self::extractErrorMessage($exception));

                    return;
                }

                Notification::make()
                    ->title('Afiliator Diblokir')
                    ->body('Akun afiliator berhasil diblokir.')
                    ->success()
                    ->send();
            });
    }

    public static function unblock(): Action
    {
        return Action::make('unblock')
            ->label('Aktifkan Kembali')
            ->icon(Heroicon::OutlinedLockOpen)
            ->color('success')
            ->requiresConfirmation()
            ->modalHeading('Aktifkan Kembali Afiliator')
            ->modalDescription('Status afiliator akan kembali disetujui dan kode referral dapat digunakan lagi.')
            ->visible(fn (Affiliate $record): bool => self::isOwner() && $record->status === 'blocked')
            ->action(function (Affiliate $record): void {
                $actor = self::currentUser();

                if (! $actor instanceof User) {
                    self::notifyError('Gagal Mengaktifkan Afiliator', 'Sesi pengguna tidak valid.');

                    return;
                }

                try {
                    app(AdminVerificationService::class)->unblockAffiliate($actor, $record);
                    $record->refresh();
                } catch (AuthorizationException|ValidationException $exception) {
                    self::notifyError('Gagal Mengaktifkan Afiliator', self::extractErrorMessage($exception));

                    return;
                }

                Notification::make()
                    ->title('Afiliator Diaktifkan')
                    ->body('Akun afiliator berhasil diaktifkan kembali.')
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
