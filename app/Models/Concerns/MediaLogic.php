<?php

namespace App\Models\Concerns;

trait MediaLogic
{
    public function url(): string
    {
        return media_url($this->path);
    }
}
