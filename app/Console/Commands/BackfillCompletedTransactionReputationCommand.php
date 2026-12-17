<?php

namespace App\Console\Commands;

use App\Enums\TransactionStatus;
use App\Models\Transaction;
use App\Services\SettlementService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('reputation:backfill-completed-transactions')]
#[Description('Catat poin reputasi (+10 Pts) secara idempoten untuk transaksi COMPLETED yang belum memiliki ReputationEvent')]
class BackfillCompletedTransactionReputationCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(SettlementService $settlementService): int
    {
        $completedTransactions = Transaction::query()
            ->with(['agreement.buyer', 'agreement.seller'])
            ->where('status', TransactionStatus::COMPLETED->value)
            ->orderBy('transaction_id')
            ->get();

        $createdEvents = 0;

        foreach ($completedTransactions as $transaction) {
            $createdEvents += $settlementService->awardCompletedTransactionReputation($transaction);
        }

        $this->info(sprintf(
            'Backfill selesai: %d transaksi COMPLETED diperiksa, %d event reputasi baru dicatat.',
            $completedTransactions->count(),
            $createdEvents
        ));

        return self::SUCCESS;
    }
}
