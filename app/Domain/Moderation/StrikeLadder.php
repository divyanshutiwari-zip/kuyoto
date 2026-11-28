<?php

namespace App\Domain\Moderation;

final class StrikeLadder
{
    public function __construct(private readonly int $warnAt = 1, private readonly int $hideAt = 2, private readonly int $suspendAt = 3, private readonly int $hideDays = 7)
    {
    }

    /** @return array{action: string, hide_days: int} */
    public function actionFor(int $activeStrikes): array
    {
        return match (true) {
            $activeStrikes >= $this->suspendAt => ['action' => 'suspend', 'hide_days' => 0],
            $activeStrikes >= $this->hideAt => ['action' => 'hide', 'hide_days' => $this->hideDays],
            $activeStrikes >= $this->warnAt => ['action' => 'warn', 'hide_days' => 0],
            default => ['action' => 'none', 'hide_days' => 0],
        };
    }
}
