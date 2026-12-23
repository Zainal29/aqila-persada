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
                ->label('Kirim WA Tagihan')
                ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                ->color('success')
                ->visible(fn (): bool => $this->resolveWhatsAppUrl() !== null)
                ->url(fn (): string => (string) $this->resolveWhatsAppUrl(), shouldOpenInNewTab: true),
        ];
    }

    private function resolveWhatsAppUrl(): ?string
    {
        $record = $this->getRecord();

        if (! $record instanceof ManualTransferProof) {
            return null;
        }

        $record->loadMissing('invoice.student', 'invoice.order.package');
        $invoice = $record->invoice;

        if (! $invoice instanceof Invoice) {
            return null;
        }

        return app(NotificationTemplateService::class)->buildInvoiceWhatsAppUrlForStatus($invoice);
    }
}
