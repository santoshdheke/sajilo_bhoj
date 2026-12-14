<?php

namespace Modules\School\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * School-only details that don't belong in the shared companies table. One per school.
 */
class SchoolProfile extends Model
{
    protected $connection = 'school';

    /** established_year is in Bikram Sambat (B.S.). */
    protected $fillable = ['company_id', 'pan_number', 'registration_number', 'principal_name', 'established_year'];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
