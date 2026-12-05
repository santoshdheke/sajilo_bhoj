<?php

namespace Modules\Restaurant\Models;

use App\Models\Billing\Subscription as BaseSubscription;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Restaurant\Models\Concerns\BelongsToCompany;

class Subscription extends BaseSubscription
{
    use BelongsToCompany;

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'plan_id')->withoutGlobalScope('restaurant');
    }
}
