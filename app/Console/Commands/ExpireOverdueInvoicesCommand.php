<?php

namespace App\Console\Commands;

use App\Services\PaymentSettlementService;
use Illuminate\Console\Command;

class ExpireOverdueInvoicesCommand extends Command
{
    protected $signature = 'invoices:expire';

    protected $description = 'Batalkan tagihan pending yang melewati batas bayar dan tidak sedang dijeda.';

    public function handle(PaymentSettlementService $settlementService): int
    {
        $expiredCount = $settlementService->expireOverdueInvoices();

        $this->info("Tagihan dibatalkan: {$expiredCount}");

        return self::SUCCESS;
    }
}
