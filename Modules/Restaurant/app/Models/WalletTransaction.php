<?php

namespace Modules\Restaurant\Models;

use App\Models\Billing\WalletTransaction as BaseWalletTransaction;
use Modules\Restaurant\Models\Concerns\BelongsToCompany;

/** Shared billing model (App\Models\Billing\WalletTransaction), limited to the current restaurant. */
class WalletTransaction extends BaseWalletTransaction
{
    use BelongsToCompany;
}
