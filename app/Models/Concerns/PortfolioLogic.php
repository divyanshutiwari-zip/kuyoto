<?php

namespace App\Models\Concerns;

trait PortfolioLogic
{
    public function thumbnailUrl(): ?string
    {
        return media_url($this->thumbnail_path);
    }
}
