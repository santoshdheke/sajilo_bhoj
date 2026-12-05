<?php

namespace Modules\Restaurant\Models;

use App\Models\Billing\EarningTransaction as BaseEarningTransaction;
use Modules\Restaurant\Models\Concerns\BelongsToCompany;

/** Shared billing model (App\Models\Billing\EarningTransaction), limited to the current restaurant. */
class EarningTransaction extends BaseEarningTransaction
{
    use BelongsToCompany;
}
