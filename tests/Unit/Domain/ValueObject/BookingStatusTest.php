<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\ValueObject;

use App\Domain\Booking\ValueObject\BookingStatus;
use PHPUnit\Framework\TestCase;

final class BookingStatusTest extends TestCase
{
    public function test_pending_can_only_become_confirmed_or_expired(): void
    {
        self::assertTrue(BookingStatus::Pending->canTransitionTo(BookingStatus::Confirmed));
        self::assertTrue(BookingStatus::Pending->canTransitionTo(BookingStatus::Expired));

        self::assertFalse(BookingStatus::Pending->canTransitionTo(BookingStatus::Completed));
        self::assertFalse(BookingStatus::Pending->canTransitionTo(BookingStatus::Cancelled));
    }

    public function test_confirmed_can_be_completed_or_cancelled(): void
    {
        self::assertTrue(BookingStatus::Confirmed->canTransitionTo(BookingStatus::Completed));
        self::assertTrue(BookingStatus::Confirmed->canTransitionTo(BookingStatus::Cancelled));
        self::assertTrue(BookingStatus::Confirmed->canTransitionTo(BookingStatus::CancelledWithPenalty));

        self::assertFalse(BookingStatus::Confirmed->canTransitionTo(BookingStatus::Expired));
        self::assertFalse(BookingStatus::Confirmed->canTransitionTo(BookingStatus::Pending));
    }

    public function test_terminal_states_allow_no_transition(): void
    {
        foreach ([
            BookingStatus::Completed,
            BookingStatus::Cancelled,
            BookingStatus::CancelledWithPenalty,
            BookingStatus::Expired,
        ] as $status) {
            self::assertTrue($status->isFinal(), $status->value . ' devrait etre terminal');
            self::assertSame([], $status->allowedTransitions());
        }
    }

    public function test_cancelled_helper(): void
    {
        self::assertTrue(BookingStatus::Cancelled->isCancelled());
        self::assertTrue(BookingStatus::CancelledWithPenalty->isCancelled());
        self::assertFalse(BookingStatus::Confirmed->isCancelled());
    }
}
