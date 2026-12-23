<?php

namespace App\Filament\Resources\ManualTransferProofs\Pages;

use App\Filament\Resources\ManualTransferProofs\Actions\VerificationActions;
use App\Filament\Resources\ManualTransferProofs\ManualTransferProofResource;
use App\Models\Invoice;
use App\Models\ManualTransferProof;
use App\Services\NotificationTemplateService;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewManualTransferProof extends ViewRecord
{
    protected static string $resource = ManualTransferProofResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ...VerificationActions::all(),
            Action::make('whatsapp_invoice')
                ->label(fn (): string => match ($this->currentProofStatus()) {
                    'underpaid' => 'Kirim WA Kurang Bayar',
                    'rejected' => 'Kirim WA Bukti Ditolak',
                    default => 'Kirim WA Tagihan',
                })
                ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                ->color('success')
                ->visible(fn (): bool => $this->resolveWhatsAppUrl() !== null)
                ->url(fn (): string => (string) $this->resolveWhatsAppUrl(), shouldOpenInNewTab: true),
        ];
    }

    private function currentProofStatus(): ?string
    {
        $record = $this->getRecord();

        return $record instanceof ManualTransferProof ? $record->status : null;
    }

    private function resolveWhatsAppUrl(): ?string
    {
        $record = $this->getRecord();

        if (! $record instanceof ManualTransferProof) {
            return null;
        }

        $record->load(['invoice.student', 'invoice.order.package']);

        if (! $record->invoice instanceof Invoice) {
            return null;
        }

        return app(NotificationTemplateService::class)->buildManualProofWhatsAppUrlForStatus($record);
    }
}
