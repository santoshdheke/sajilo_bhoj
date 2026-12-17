<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * A SajiloBhoj team member who signs in to the control panel on the main domain
 * (guard "main"). Stored in the common database. Create one with `php artisan main:admin`.
 */
class SuperAdmin extends Authenticatable
{
    protected $connection = 'mysql';

    protected $table = 'super_admins';

    protected $fillable = ['name', 'email', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = ['password' => 'hashed'];
}
