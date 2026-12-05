<?php

namespace Modules\Restaurant\Models;

use App\Models\Billing\WithdrawalRequest as BaseWithdrawalRequest;
use Modules\Restaurant\Models\Concerns\BelongsToCompany;

/** Shared billing model (App\Models\Billing\WithdrawalRequest), limited to the current restaurant. */
class WithdrawalRequest extends BaseWithdrawalRequest
{
    use BelongsToCompany;
}
