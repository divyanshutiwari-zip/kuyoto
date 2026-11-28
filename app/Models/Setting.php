<?php

namespace App\Models;

use App\Models\Concerns\SettingLogic;
use Illuminate\Database\Eloquent\Model;

/** Generated from the Kuyoto schema spec. Custom behaviour lives in App\Models\Concerns. */
class Setting extends Model
{
    use SettingLogic;

    protected $table = 'settings';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [

        ];
    }

}
