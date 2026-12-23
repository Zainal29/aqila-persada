<?php

namespace App\Filament\Resources\Complaints\Actions;

use App\Models\Complaint;
use App\Models\User;
use App\Services\AdminOperationsService;
use Carbon\CarbonInterface;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Throwable;

class ComplaintActions
{
    /**
     * @return list<Action>
     */
    public static function all(): array
    {
        return [
            self::startReview(),
            self::resolve(),
        ];
    }

    public static function startReview(): Action
    {
        return Action::make('startReview')
            ->label('Mulai Tinjau')
            ->icon(Heroicon::OutlinedMagnifyingGlass)
            ->color('info')
            ->requiresConfirmation()
            ->modalHeading('Mulai Tinjau Keluhan')
            ->modalDescription('Status keluhan akan diubah menjadi sedang ditinjau dan ditugaskan ke akun kamu.')
            ->visible(fn (Complaint $record): bool => self::canOperate() && $record->status === 'open')
            ->action(function (Complaint $record): void {
                $actor = self::currentUser();

                if (! $actor instanceof User) {
                    self::notifyError('Gagal Meninjau Keluhan', 'Sesi pengguna tidak valid.');

                    return;
                }

                try {
                    app(AdminOperationsService::class)->startReview($actor, $record);
                    $record->refresh();
                } catch (AuthorizationException|ValidationException $exception) {
                    self::notifyError('Gagal Meninjau Keluhan', self::extractErrorMessage($exception));

                    return;
                }

                Notification::make()
                    ->title('Keluhan Mulai Ditinjau')
                    ->body('Status keluhan berhasil diperbarui.')
                    ->success()
                    ->send();
            });
    }

    public static function resolve(): Action
    {
        return Action::make('resolve')
            ->label('Selesaikan Keluhan')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->modalHeading('Selesaikan Keluhan Siswa')
            ->schema([
                Select::make('resolution_action')
                    ->label('Tindakan Penyelesaian')
                    ->options(fn (Complaint $record): array => $record->class_session_id !== null
                        ? [
                            'reschedule' => 'Jadwalkan Ulang Sesi',
                            'manual_admin_support' => 'Bantuan Manual Admin Pusat',
                            'dismissed' => 'Ditolak / Selesai Tanpa Tindakan',
                        ]
                        : [
                            'manual_admin_support' => 'Bantuan Manual Admin Pusat',
                            'dismissed' => 'Ditolak / Selesai Tanpa Tindakan',
                        ])
                    ->default('manual_admin_support')
                    ->live()
                    ->required(),
                DateTimePicker::make('scheduled_at')
                    ->label('Jadwal Baru Sesi')
                    ->seconds(false)
                    ->visible(fn (Get $get): bool => $get('resolution_action') === 'reschedule')
                    ->required(fn (Get $get): bool => $get('resolution_action') === 'reschedule'),
                Textarea::make('admin_note')
                    ->label('Catatan Admin Pusat')
                    ->required()
                    ->maxLength(2000)
                    ->rows(4),
            ])
            ->visible(fn (Complaint $record): bool => self::canOperate() && in_array($record->status, ['open', 'reviewing'], true))
            ->action(function (Complaint $record, array $data): void {
                $actor = self::currentUser();

                if (! $actor instanceof User) {
                    self::notifyError('Gagal Menyelesaikan Keluhan', 'Sesi pengguna tidak valid.');

                    return;
                }

                $rawDate = $data['scheduled_at'] ?? null;
                $newScheduledAt = null;

                if ($rawDate instanceof CarbonInterface) {
                    $newScheduledAt = $rawDate;
                } elseif (is_string($rawDate) && trim($rawDate) !== '') {
                    try {
                        $newScheduledAt = Carbon::parse($rawDate);
                    } catch (Throwable) {
                        self::notifyError('Gagal Menyelesaikan Keluhan', 'Format jadwal baru tidak valid.');

                        return;
                    }
                }

                try {
                    app(AdminOperationsService::class)->resolveComplaint(
                        $actor,
                        $record,
                        (string) ($data['resolution_action'] ?? ''),
                        (string) ($data['admin_note'] ?? ''),
                        $newScheduledAt,
                    );
                    $record->refresh();
                } catch (AuthorizationException|ValidationException $exception) {
                    self::notifyError('Gagal Menyelesaikan Keluhan', self::extractErrorMessage($exception));

                    return;
                }

                Notification::make()
                    ->title('Keluhan Diselesaikan')
                    ->body('Tindak lanjut dan catatan Admin Pusat berhasil disimpan.')
                    ->success()
                    ->send();
            });
    }

    private static function currentUser(): ?User
    {
        $user = Filament::auth()->user();

        return $user instanceof User ? $user : null;
    }

    private static function canOperate(): bool
    {
        $user = self::currentUser();

        return $user instanceof User && ! $user->isBlocked() && $user->hasAnyRole(['pemilik', 'staf_jaga']);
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
