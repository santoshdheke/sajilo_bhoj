<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Billing\Subscription;
use App\Models\Company;
use App\Billing\Billing;

/**
 * Prepaid subscriptions: take the hourly plan charges and pause the ones that ran out of balance.
 * (Also happens on admin/website visits; this keeps idle restaurants and shops up to date.)
 */
class SettleBilling extends Command
{
    protected $signature = 'billing:settle';

    protected $description = 'Charge running subscriptions from company balances';

    public function handle(): int
    {
        $n = 0;
        // Every company type (restaurant, shop) that has a subscription.
        Company::whereIn('id', Subscription::select('company_id'))->each(function ($company) use (&$n) {
            Billing::settle($company);
            $n++;
        });

        $this->info("Settled {$n} companies.");

        return self::SUCCESS;
    }
}
