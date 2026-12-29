<?php

namespace App\Filament\Resources\Affiliates\Pages;

use App\Filament\Resources\Affiliates\AffiliateResource;
use App\Models\Affiliate;
use App\Services\StudentOperationsService;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditAffiliate extends EditRecord
{
    protected static string $resource = AffiliateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        $record = $this->getRecord();

        if (! $record instanceof Affiliate || ! $record->wasChanged('bank_account_number')) {
            return;
        }

        $normalized = StudentOperationsService::normalizeAccountDigits($record->bank_account_number);
        $hasDuplicate = false;

        if ($normalized !== '') {
            $otherNumbers = Affiliate::query()
                ->where('id', '!=', $record->id)
                ->pluck('bank_account_number');

            foreach ($otherNumbers as $otherNumber) {
                if (is_string($otherNumber) && StudentOperationsService::normalizeAccountDigits($otherNumber) === $normalized) {
                    $hasDuplicate = true;
                    break;
                }
            }
        }

        if ($record->duplicate_account_flag !== $hasDuplicate) {
            $record->update(['duplicate_account_flag' => $hasDuplicate]);
        }
    }
}
