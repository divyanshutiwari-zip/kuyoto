<?php

namespace Tests\Unit;

use App\Domain\Booking\BookingStateMachine;
use PHPUnit\Framework\TestCase;

class BookingStateMachineTest extends TestCase
{
    public function test_happy_path_is_allowed(): void
    {
        $m = new BookingStateMachine;
        $path = ['requested', 'accepted', 'payment_pending', 'paid', 'in_progress', 'delivered', 'approved', 'payout_released', 'completed'];
        for ($i = 1; $i < count($path); $i++) {
            $this->assertTrue($m->can($path[$i - 1], $path[$i]), $path[$i - 1].' → '.$path[$i]);
        }
    }

    public function test_cannot_skip_payment(): void
    {
        $m = new BookingStateMachine;
        $this->assertFalse($m->can('accepted', 'in_progress'));
        $this->assertFalse($m->can('requested', 'paid'));
        $this->assertFalse($m->can('completed', 'refunded'));
    }
}
