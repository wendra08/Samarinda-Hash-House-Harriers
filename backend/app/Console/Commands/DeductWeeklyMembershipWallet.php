<?php

namespace App\Console\Commands;

use App\Services\MemberWalletService;
use Illuminate\Console\Command;

class DeductWeeklyMembershipWallet extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'membership:deduct-weekly';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Potong saldo e-wallet membership secara otomatis setiap minggu pada hari Minggu';

    /**
     * Execute the console command.
     */
    public function handle(MemberWalletService $walletService): int
    {
        $count = $walletService->processWeeklySundayDeductions();

        $this->info("Berhasil memproses {$count} potongan mingguan e-wallet membership.");

        return self::SUCCESS;
    }
}
