<?php

namespace App\Filament\Resources\Branches\Actions;

use App\Models\Branch;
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

class BranchVerificationActions
{
    /**
     * @return list<Action>
     */
    public static function all(): array
    {
        return [
            self::survey(),
            self::approve(),
            self::verifyPurple(),
            self::reject(),
            self::revoke(),
        ];
    }

    public static function survey(): Action
    {
        return Action::make('survey')
            ->label('Mulai Survei')
            ->icon(Heroicon::OutlinedMagnifyingGlass)
            ->color('info')
            ->requiresConfirmation()
            ->modalHeading('Pindahkan ke Tahap Survei')
            ->modalDescription('Status cabang akan berubah menjadi survei lokasi sebelum keputusan akhir.')
            ->visible(fn (Branch $record): bool => self::isOwner() && $record->status === 'pending')
            ->action(function (Branch $record): void {
                $actor = self::currentUser();

                if (! $actor instanceof User) {
                    self::notifyError('Gagal Memperbarui Status', 'Sesi pengguna tidak valid.');

                    return;
                }

                try {
                    app(AdminVerificationService::class)->markBranchSurvey($actor, $record);
                    $record->refresh();
                } catch (AuthorizationException|ValidationException $exception) {
                    self::notifyError('Gagal Memperbarui Status', self::extractErrorMessage($exception));

                    return;
                }

                Notification::make()
                    ->title('Cabang Masuk Tahap Survei')
                    ->body('Status cabang berhasil diubah menjadi survei.')
                    ->success()
                    ->send();
            });
    }

    public static function approve(): Action
    {
        return Action::make('approve')
            ->label('Setujui Cabang')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->modalHeading('Setujui Cabang')
            ->schema([
                Toggle::make('purple_verified')
                    ->label('Sekaligus Berikan Verifikasi Ungu')
                    ->default(false),
            ])
            ->visible(fn (Branch $record): bool => self::isOwner() && in_array($record->status, ['pending', 'survey'], true))
            ->action(function (Branch $record, array $data): void {
                $actor = self::currentUser();

                if (! $actor instanceof User) {
                    self::notifyError('Gagal Menyetujui Cabang', 'Sesi pengguna tidak valid.');

                    return;
                }

                try {
                    app(AdminVerificationService::class)->approveBranch(
                        $actor,
                        $record,
                        (bool) ($data['purple_verified'] ?? false),
                    );
                    $record->refresh();
                } catch (AuthorizationException|ValidationException $exception) {
                    self::notifyError('Gagal Menyetujui Cabang', self::extractErrorMessage($exception));

                    return;
                }

                Notification::make()
                    ->title('Cabang Disetujui')
                    ->body('Cabang berhasil disetujui dan siap digunakan.')
                    ->success()
                    ->send();
            });
    }

    public static function verifyPurple(): Action
    {
        return Action::make('verifyPurple')
            ->label('Verifikasi Ungu')
            ->icon(Heroicon::OutlinedCheckBadge)
            ->color('info')
            ->requiresConfirmation()
            ->modalHeading('Berikan Verifikasi Ungu')
            ->modalDescription('Tandai cabang ini sudah lulus verifikasi lapangan lanjutan.')
            ->visible(fn (Branch $record): bool => self::isOwner() && $record->status === 'approved' && $record->purple_verified_at === null)
            ->action(function (Branch $record): void {
                $actor = self::currentUser();

                if (! $actor instanceof User) {
                    self::notifyError('Gagal Memberi Verifikasi Ungu', 'Sesi pengguna tidak valid.');

                    return;
                }

                try {
                    app(AdminVerificationService::class)->verifyBranchPurple($actor, $record);
                    $record->refresh();
                } catch (AuthorizationException|ValidationException $exception) {
                    self::notifyError('Gagal Memberi Verifikasi Ungu', self::extractErrorMessage($exception));

                    return;
                }

                Notification::make()
                    ->title('Verifikasi Ungu Diberikan')
                    ->body('Status verifikasi ungu cabang berhasil disimpan.')
                    ->success()
                    ->send();
            });
    }

    public static function reject(): Action
    {
        return Action::make('reject')
            ->label('Tolak Cabang')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->modalHeading('Tolak Pengajuan Cabang')
            ->schema([
                Textarea::make('rejection_reason')
                    ->label('Alasan Penolakan')
                    ->required()
                    ->maxLength(1000)
                    ->rows(3),
            ])
            ->visible(fn (Branch $record): bool => self::isOwner() && in_array($record->status, ['pending', 'survey'], true))
            ->action(function (Branch $record, array $data): void {
                $actor = self::currentUser();

                if (! $actor instanceof User) {
                    self::notifyError('Gagal Menolak Cabang', 'Sesi pengguna tidak valid.');

                    return;
                }

                try {
                    app(AdminVerificationService::class)->rejectBranch(
                        $actor,
                        $record,
                        (string) ($data['rejection_reason'] ?? ''),
                    );
                    $record->refresh();
                } catch (AuthorizationException|ValidationException $exception) {
                    self::notifyError('Gagal Menolak Cabang', self::extractErrorMessage($exception));

                    return;
                }

                Notification::make()
                    ->title('Cabang Ditolak')
                    ->body('Pengajuan cabang telah ditolak.')
                    ->success()
                    ->send();
            });
    }

    public static function revoke(): Action
    {
        return Action::make('revoke')
            ->label('Cabut Cabang')
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('danger')
            ->modalHeading('Cabut Status Cabang Mandiri')
            ->modalDescription('Semua kelas reguler berstatus menunggu atau disetujui di cabang ini akan otomatis ditutup.')
            ->schema([
                Textarea::make('rejection_reason')
                    ->label('Alasan Pencabutan')
                    ->required()
                    ->maxLength(1000)
                    ->rows(3),
            ])
            ->visible(fn (Branch $record): bool => self::isOwner() && ! $record->is_central && $record->status === 'approved')
            ->action(function (Branch $record, array $data): void {
                $actor = self::currentUser();

                if (! $actor instanceof User) {
                    self::notifyError('Gagal Mencabut Cabang', 'Sesi pengguna tidak valid.');

                    return;
                }

                try {
                    app(AdminVerificationService::class)->revokeBranch(
                        $actor,
                        $record,
                        (string) ($data['rejection_reason'] ?? ''),
                    );
                    $record->refresh();
                } catch (AuthorizationException|ValidationException $exception) {
                    self::notifyError('Gagal Mencabut Cabang', self::extractErrorMessage($exception));

                    return;
                }

                Notification::make()
                    ->title('Cabang Dicabut')
                    ->body('Status cabang dicabut dan kelas terkait telah ditutup.')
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
