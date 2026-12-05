<?php

namespace App\Models\Billing;

use App\Models\Company;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One change to a company's prepaid plan balance: topup, charge or bonus (from referral earnings). */
class WalletTransaction extends Model
{
    protected $connection = 'mysql';

    protected $table = 'wallet_transactions';

    protected $fillable = ['company_id', 'type', 'source_company_id', 'amount', 'balance_after', 'note'];

    protected $casts = ['amount' => 'decimal:2', 'balance_after' => 'decimal:2'];

    public function source(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'source_company_id');
    }
}
