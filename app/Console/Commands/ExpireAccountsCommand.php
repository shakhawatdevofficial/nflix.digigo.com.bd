<?php

namespace App\Console\Commands;

use App\Models\Account;
use Illuminate\Console\Command;

class ExpireAccountsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'accounts:expire';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Mark accounts whose expiry time has passed as expired';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $updated = Account::query()
            ->where('expires_at', '<=', now())
            ->whereIn('status', ['unused', 'used'])
            ->update(['status' => 'expired']);

        $this->info("Marked {$updated} account(s) as expired.");

        return self::SUCCESS;
    }
}
