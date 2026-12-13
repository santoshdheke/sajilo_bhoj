<?php

namespace Modules\Restaurant\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Restaurant\Models\Concerns\BelongsToCompany;

/** A message sent from the website's Contact page. */
class ContactMessage extends Model
{
    use BelongsToCompany;

    protected $connection = 'restaurant';

    protected $fillable = ['company_id', 'name', 'email', 'subject', 'message', 'read_at'];

    protected $casts = ['read_at' => 'datetime'];
}
