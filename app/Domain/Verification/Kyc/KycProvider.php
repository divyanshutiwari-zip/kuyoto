<?php

namespace App\Domain\Verification\Kyc;

use App\Models\Verification;

interface KycProvider
{
    /** true = verified, false = failed, null = cannot decide (a person in Superadmin reviews it). */
    public function check(Verification $v): ?bool;
}
