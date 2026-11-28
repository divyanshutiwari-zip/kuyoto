<?php

namespace App\Domain\Booking;

use DomainException;

/** Booking life cycle (spec 8.3). */
final class BookingStateMachine
{
    public const TRANSITIONS = [
        'draft' => ['requested', 'cancelled'],
        'requested' => ['accepted', 'countered', 'rejected', 'expired', 'cancelled'],
        'countered' => ['accepted', 'rejected', 'expired', 'cancelled'],
        'accepted' => ['payment_pending', 'cancelled', 'expired'],
        'payment_pending' => ['paid', 'cancelled', 'expired'],
        'paid' => ['in_progress', 'cancelled', 'disputed'],
        'in_progress' => ['delivered', 'disputed', 'cancelled'],
        'delivered' => ['revision_requested', 'approved', 'disputed'],
        'revision_requested' => ['delivered', 'disputed'],
        'approved' => ['payout_released', 'disputed'],
        'payout_released' => ['completed'],
        'disputed' => ['refunded', 'resolved'],
        'resolved' => ['payout_released', 'completed'],
        'cancelled' => ['refunded'],
        'rejected' => [], 'expired' => [], 'refunded' => [], 'completed' => [],
    ];

    public const PAID_STATES = ['paid', 'in_progress', 'delivered', 'revision_requested', 'approved', 'payout_released', 'completed', 'disputed', 'resolved'];

    public const OPEN_STATES = ['requested', 'countered', 'accepted', 'payment_pending', 'paid', 'in_progress', 'delivered', 'revision_requested', 'approved', 'disputed'];

    public static function states(): array
    {
        return array_keys(self::TRANSITIONS);
    }

    public function can(string $from, string $to): bool
    {
        return in_array($to, self::TRANSITIONS[$from] ?? [], true);
    }

    public function assert(string $from, string $to): void
    {
        if (! $this->can($from, $to)) {
            throw new DomainException("Illegal booking transition {$from} → {$to}.");
        }
    }

    public function isTerminal(string $state): bool
    {
        return (self::TRANSITIONS[$state] ?? []) === [];
    }

    /** Kanban column for the creator board. */
    public static function column(string $state): string
    {
        return match (true) {
            in_array($state, ['requested', 'countered', 'accepted', 'payment_pending'], true) => 'new',
            in_array($state, ['paid', 'in_progress', 'revision_requested'], true) => 'in_progress',
            in_array($state, ['delivered', 'approved', 'disputed'], true) => 'delivered',
            in_array($state, ['payout_released', 'completed', 'resolved'], true) => 'paid',
            default => 'closed',
        };
    }
}
