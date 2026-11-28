<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Generated from the Kuyoto schema spec. Custom behaviour lives in App\Models\Concerns. */
class OtpCode extends Model
{

    protected $table = 'otp_codes';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }

}
