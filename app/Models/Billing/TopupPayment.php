<?php

namespace App\Models\Billing;

use Illuminate\Database\Eloquent\Model;

/** One Khalti / eSewa top-up attempt. Balance is added only once the gateway confirms it. */
class TopupPayment extends Model
{
    protected $connection = 'mysql';

    protected $table = 'topup_payments';

    protected $fillable = ['company_id', 'user_id', 'gateway', 'amount', 'status', 'reference', 'gateway_token', 'gateway_txn_id', 'response', 'completed_at'];

    protected $casts = ['amount' => 'decimal:2', 'response' => 'array', 'completed_at' => 'datetime'];

    public function gatewayName(): string
    {
        return $this->gateway === 'esewa' ? 'eSewa' : 'Khalti';
    }
}
