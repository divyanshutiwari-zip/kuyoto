<?php

namespace App\Models;

use App\Models\Concerns\ImmutableLogic;
use Illuminate\Database\Eloquent\Model;

/** Generated from the Kuyoto schema spec. Custom behaviour lives in App\Models\Concerns. */
class LedgerEntry extends Model
{
    use ImmutableLogic;

    protected $table = 'ledger_entries';

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [

        ];
    }

}
