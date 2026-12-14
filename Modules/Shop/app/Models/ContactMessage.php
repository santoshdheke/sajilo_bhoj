<?php

namespace Modules\Shop\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Shop\Models\Concerns\BelongsToShop;

/** A message sent from the storefront's Contact page. */
class ContactMessage extends Model
{
    use BelongsToShop;

    protected $connection = 'shop';

    protected $fillable = ['company_id', 'name', 'phone', 'email', 'subject', 'message', 'read_at'];

    protected $casts = ['read_at' => 'datetime'];
}
