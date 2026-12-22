<?php

namespace App\Filament\Resources\AffiliateCommissions\Actions;

use App\Models\AffiliateCommission;
use App\Models\User;
use App\Services\FinancePayoutService;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class AffiliateCommissionActions
{
    /**
     * @return list<Action>
     */
    public static function all(): array
    {
        return [
            self::markEligible(),
            self::pay(),
            self::cancel(),
        ];
    }

    public static function markEligible(): Action
    {
        return Action::make('markEligible')
            ->label('Tandai Siap Cair')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('info')
            ->requiresConfirmation()
            ->modalHeading('Tandai Komisi Siap Cair')
            ->modalDescription('Status komisi akan berubah dari menunggu menjadi siap cair (eligible).')
            ->visible(fn (AffiliateCommission $record): bool => self::isOwner() && $record->status === 'pending')
            ->action(function (AffiliateCommission $record): void {
                $actor = self::currentUser();

                if (! $actor instanceof User) {
                    self::notifyError('Gagal Memproses Komisi', 'Sesi pengguna tidak valid.');

                    return;
                }

                try {
                    app(FinancePayoutService::class)->markCommissionEligible($actor, $record);
                    $record->refresh();
                } catch (AuthorizationException|ValidationException $exception) {
                    self::notifyError('Gagal Memproses Komisi', self::extractErrorMessage($exception));

                    return;
                }

                Notification::make()
                    ->title('Komisi Siap Cair')
                    ->body('Komisi berhasil ditandai siap dicairkan.')
                    ->success()
                    ->send();
            });
    }

    public static function pay(): Action
    {
        return Action::make('pay')
            ->label('Bayarkan Komisi')
            ->icon(Heroicon::OutlinedBanknotes)
            ->color('success')
            ->modalHeading('Bayarkan Komisi Afiliator')
            ->modalDescription('Unggah bukti transfer (PDF, JPG, atau PNG maks 4 MB). Bukti disimpan di penyimpanan privat.')
            ->schema([
                FileUpload::make('transfer_proof')
                    ->label('Bukti Transfer')
                    ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                    ->maxSize(4096)
                    ->storeFiles(false)
                    ->required(),
            ])
            ->visible(fn (AffiliateCommission $record): bool => self::isOwner() && $record->status === 'eligible')
            ->action(function (AffiliateCommission $record, array $data): void {
                $actor = self::currentUser();

                if (! $actor instanceof User) {
                    self::notifyError('Gagal Membayar Komisi', 'Sesi pengguna tidak valid.');

                    return;
                }

                $rawFile = $data['transfer_proof'] ?? null;
                if (is_array($rawFile)) {
                    $rawFile = reset($rawFile);
                }

                if (! $rawFile instanceof UploadedFile) {
                    self::notifyError('Gagal Membayar Komisi', 'Bukti transfer wajib diunggah.');

                    return;
                }

                try {
                    app(FinancePayoutService::class)->payCommission($actor, $record, $rawFile);
                    $record->refresh();
                } catch (AuthorizationException|ValidationException $exception) {
                    self::notifyError('Gagal Membayar Komisi', self::extractErrorMessage($exception));

                    return;
                }

                Notification::make()
                    ->title('Komisi Dibayarkan')
                    ->body('Pencairan komisi berhasil dicatat beserta bukti transfer privat.')
                    ->success()
                    ->send();
            });
    }

    public static function cancel(): Action
    {
        return Action::make('cancel')
            ->label('Batalkan Komisi')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading('Batalkan Komisi Afiliator')
            ->modalDescription('Komisi yang dibatalkan tidak bisa diproses atau dicairkan kembali.')
            ->visible(fn (AffiliateCommission $record): bool => self::isOwner() && in_array($record->status, ['pending', 'eligible'], true))
            ->action(function (AffiliateCommission $record): void {
                $actor = self::currentUser();

                if (! $actor instanceof User) {
                    self::notifyError('Gagal Membatalkan Komisi', 'Sesi pengguna tidak valid.');

                    return;
                }

                try {
                    app(FinancePayoutService::class)->cancelCommission($actor, $record);
                    $record->refresh();
                } catch (AuthorizationException|ValidationException $exception) {
                    self::notifyError('Gagal Membatalkan Komisi', self::extractErrorMessage($exception));

                    return;
                }

                Notification::make()
                    ->title('Komisi Dibatalkan')
                    ->body('Status komisi berhasil diubah menjadi dibatalkan.')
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
