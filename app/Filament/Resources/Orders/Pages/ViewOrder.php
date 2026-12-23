<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Invoice;
use App\Models\Order;
use App\Services\NotificationTemplateService;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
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

        if (! $record instanceof Order) {
            return null;
        }

        $record->loadMissing('latestInvoice.student', 'latestInvoice.order.package');
        $invoice = $record->latestInvoice;

        if (! $invoice instanceof Invoice) {
            return null;
        }

        return app(NotificationTemplateService::class)->buildInvoiceWhatsAppUrlForStatus($invoice);
    }
}
