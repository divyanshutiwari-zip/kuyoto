<?php

namespace App\Models\Concerns;

use App\Domain\Settings\SettingCaster;

trait SettingLogic
{
    public function typedValue(): mixed
    {
        return SettingCaster::cast($this->value, $this->type);
    }

    public function optionList(): array
    {
        return $this->options ? (json_decode($this->options, true) ?? []) : [];
    }
}
