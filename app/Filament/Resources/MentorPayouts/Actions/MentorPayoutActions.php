<?php

namespace App\Filament\Resources\MentorPayouts\Actions;

use App\Models\Branch;
use App\Models\ClassSession;
use App\Models\MentorPayout;
use App\Models\MentorProfile;
use App\Models\Order;
use App\Models\User;
use App\Services\FinancePayoutService;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class MentorPayoutActions
{
    /**
     * @return list<Action>
     */
    public static function all(): array
    {
        return [
            self::pay(),
            self::hold(),
            self::release(),
        ];
    }

    public static function create(): Action
    {
        return Action::make('createPayout')
            ->label('Catat Pencairan Baru')
            ->icon(Heroicon::OutlinedPlus)
            ->color('primary')
            ->modalHeading('Catat Honor Mengajar / Komisi Cabang')
            ->schema([
                Select::make('mentor_id')
                    ->label('Mentor')
                    ->options(fn (): array => MentorProfile::query()
                        ->with('user')
                        ->where('status', 'approved')
                        ->get()
                        ->mapWithKeys(fn (MentorProfile $profile): array => [
                            $profile->id => ($profile->user instanceof User ? $profile->user->name : 'Mentor #'.$profile->id).' (#'.$profile->id.')',
                        ])
                        ->all())
                    ->searchable()
                    ->live()
                    ->required(),
                Select::make('payout_type')
                    ->label('Jenis Pencairan')
                    ->options([
                        'teaching' => 'Honor Mengajar',
                        'branch_commission' => 'Komisi Cabang',
                    ])
                    ->default('teaching')
                    ->live()
                    ->required(),
                Select::make('class_session_id')
                    ->label('Sesi Mengajar (Opsional)')
                    ->options(function (Get $get): array {
                        $mentorId = $get('mentor_id');
                        if (! is_numeric($mentorId)) {
                            return [];
                        }

                        $id = (int) $mentorId;

                        return ClassSession::query()
                            ->with('order')
                            ->where(function ($query) use ($id): void {
                                $query->where('mentor_id', $id)
                                    ->orWhere(function ($fallback) use ($id): void {
                                        $fallback->whereNull('mentor_id')
                                            ->whereHas('order', fn ($orderQuery) => $orderQuery->where('mentor_id', $id));
                                    });
                            })
                            ->orderByDesc('scheduled_at')
                            ->limit(100)
                            ->get()
                            ->mapWithKeys(function (ClassSession $session): array {
                                $orderCode = $session->order instanceof Order ? $session->order->order_code : '-';

                                return [
                                    $session->id => $orderCode.' — Sesi #'.$session->session_number.' ('.$session->scheduled_at->translatedFormat('d M Y').')',
                                ];
                            })
                            ->all();
                    })
                    ->searchable()
                    ->visible(fn (Get $get): bool => $get('payout_type') === 'teaching'),
                Select::make('branch_id')
                    ->label('Cabang Mandiri (Opsional)')
                    ->options(function (Get $get): array {
                        $mentorId = $get('mentor_id');
                        if (! is_numeric($mentorId)) {
                            return [];
                        }

                        return Branch::query()
                            ->where('mentor_id', (int) $mentorId)
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all();
                    })
                    ->searchable()
                    ->visible(fn (Get $get): bool => $get('payout_type') === 'branch_commission'),
                TextInput::make('amount')
                    ->label('Nominal (Rp)')
                    ->numeric()
                    ->minValue(1)
                    ->required(),
            ])
            ->visible(fn (): bool => self::isOwner())
            ->action(function (array $data): void {
                $actor = self::currentUser();

                if (! $actor instanceof User) {
                    self::notifyError('Gagal Mencatat Pencairan', 'Sesi pengguna tidak valid.');

                    return;
                }

                try {
                    app(FinancePayoutService::class)->createMentorPayout($actor, $data);
                } catch (AuthorizationException|ValidationException $exception) {
                    self::notifyError('Gagal Mencatat Pencairan', self::extractErrorMessage($exception));

                    return;
                }

                Notification::make()
                    ->title('Pencairan Dicatat')
                    ->body('Catatan pencairan mentor baru berhasil dibuat dengan status menunggu.')
                    ->success()
                    ->send();
            });
    }

    public static function hold(): Action
    {
        return Action::make('hold')
            ->label('Tahan Pencairan')
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('danger')
            ->modalHeading('Tahan Pencairan Mentor')
            ->schema([
                Textarea::make('hold_reason')
                    ->label('Alasan Penahanan')
                    ->required()
                    ->maxLength(1000)
                    ->rows(3),
            ])
            ->visible(fn (MentorPayout $record): bool => self::isOwner() && $record->status === 'pending')
            ->action(function (MentorPayout $record, array $data): void {
                $actor = self::currentUser();

                if (! $actor instanceof User) {
                    self::notifyError('Gagal Menahan Pencairan', 'Sesi pengguna tidak valid.');

                    return;
                }

                try {
                    app(FinancePayoutService::class)->holdMentorPayout(
                        $actor,
                        $record,
                        (string) ($data['hold_reason'] ?? ''),
                    );
                    $record->refresh();
                } catch (AuthorizationException|ValidationException $exception) {
                    self::notifyError('Gagal Menahan Pencairan', self::extractErrorMessage($exception));

                    return;
                }

                Notification::make()
                    ->title('Pencairan Ditahan')
                    ->body('Status pencairan diubah menjadi ditahan (held).')
                    ->success()
                    ->send();
            });
    }

    public static function release(): Action
    {
        return Action::make('release')
            ->label('Lepas Tahan')
            ->icon(Heroicon::OutlinedLockOpen)
            ->color('info')
            ->requiresConfirmation()
            ->modalHeading('Lepas Status Tahan Pencairan')
            ->modalDescription('Status pencairan akan kembali menunggu (pending) agar dapat dibayarkan.')
            ->visible(fn (MentorPayout $record): bool => self::isOwner() && $record->status === 'held')
            ->action(function (MentorPayout $record): void {
                $actor = self::currentUser();

                if (! $actor instanceof User) {
                    self::notifyError('Gagal Melepas Tahan', 'Sesi pengguna tidak valid.');

                    return;
                }

                try {
                    app(FinancePayoutService::class)->releaseMentorPayout($actor, $record);
                    $record->refresh();
                } catch (AuthorizationException|ValidationException $exception) {
                    self::notifyError('Gagal Melepas Tahan', self::extractErrorMessage($exception));

                    return;
                }

                Notification::make()
                    ->title('Status Tahan Dilepas')
                    ->body('Pencairan kembali berstatus menunggu dan siap dibayarkan.')
                    ->success()
                    ->send();
            });
    }

    public static function pay(): Action
    {
        return Action::make('pay')
            ->label('Bayarkan')
            ->icon(Heroicon::OutlinedBanknotes)
            ->color('success')
            ->modalHeading('Bayarkan Honor / Komisi Mentor')
            ->modalDescription('Unggah bukti transfer (PDF, JPG, atau PNG maks 4 MB). Bukti disimpan di penyimpanan privat.')
            ->schema([
                FileUpload::make('transfer_proof')
                    ->label('Bukti Transfer')
                    ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                    ->maxSize(4096)
                    ->storeFiles(false)
                    ->required(),
            ])
            ->visible(fn (MentorPayout $record): bool => self::isOwner() && $record->status === 'pending')
            ->action(function (MentorPayout $record, array $data): void {
                $actor = self::currentUser();

                if (! $actor instanceof User) {
                    self::notifyError('Gagal Membayar Pencairan', 'Sesi pengguna tidak valid.');

                    return;
                }

                $rawFile = $data['transfer_proof'] ?? null;
                if (is_array($rawFile)) {
                    $rawFile = reset($rawFile);
                }

                if (! $rawFile instanceof UploadedFile) {
                    self::notifyError('Gagal Membayar Pencairan', 'Bukti transfer wajib diunggah.');

                    return;
                }

                try {
                    app(FinancePayoutService::class)->payMentorPayout($actor, $record, $rawFile);
                    $record->refresh();
                } catch (AuthorizationException|ValidationException $exception) {
                    self::notifyError('Gagal Membayar Pencairan', self::extractErrorMessage($exception));

                    return;
                }

                Notification::make()
                    ->title('Pencairan Dibayarkan')
                    ->body('Pembayaran mentor berhasil dicatat beserta bukti transfer privat.')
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
