<?php

namespace App\Models;

use App\Models\Concerns\AdminLogic;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

/** Generated from the Kuyoto schema spec. Custom behaviour lives in App\Models\Concerns. */
class Admin extends Authenticatable
{
    use Notifiable, HasRoles, AdminLogic;

    protected $table = 'admins';

    protected string $guard_name = 'admin';

    protected $guarded = ['id'];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret'];

    protected function casts(): array
    {
        return [
            'is_super' => 'boolean',
            'two_factor_confirmed_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

}
