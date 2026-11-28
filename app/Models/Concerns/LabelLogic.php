<?php

namespace App\Models\Concerns;

trait LabelLogic
{
    public function label(): string
    {
        return app()->getLocale() === 'hi' && $this->name_hi ? $this->name_hi : $this->name;
    }

    public function imageUrl(): ?string
    {
        return media_url($this->image_path ?? null);
    }
}
