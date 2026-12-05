<?php

namespace Modules\Restaurant\Models;

use App\Models\Billing\TopupPayment as BaseTopupPayment;
use Modules\Restaurant\Models\Concerns\BelongsToCompany;

/** Shared billing model (App\Models\Billing\TopupPayment), limited to the current restaurant. */
class TopupPayment extends BaseTopupPayment
{
    use BelongsToCompany;
}
