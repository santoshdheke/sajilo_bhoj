<?php

namespace App\Models\Billing;

use App\Models\Company;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One change to a company's Refer & Earn earnings wallet (see App\Billing\ReferralEarnings). */
class EarningTransaction extends Model
{
    protected $connection = 'mysql';

    protected $table = 'earning_transactions';

    protected $fillable = ['company_id', 'type', 'amount', 'earnings_after', 'source_company_id', 'withdrawal_request_id', 'note'];

    protected $casts = ['amount' => 'decimal:2', 'earnings_after' => 'decimal:2'];

    /** For a bonus: the client company whose top-up earned it. */
    public function source(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'source_company_id');
    }

    public function withdrawal(): BelongsTo
    {
        return $this->belongsTo(WithdrawalRequest::class, 'withdrawal_request_id');
    }
}
