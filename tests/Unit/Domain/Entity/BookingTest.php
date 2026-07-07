<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Entity;

use App\Domain\Booking\Entity\Booking;
use App\Domain\Booking\Exception\CannotCancelBookingException;
use App\Domain\Booking\Exception\InvalidBookingTransitionException;
use App\Domain\Booking\Exception\NotWaitlistedException;
use App\Domain\Booking\ValueObject\AttendeeId;
use App\Domain\Booking\ValueObject\BookingId;
use App\Domain\Booking\ValueObject\BookingStatus;
use App\Domain\Booking\ValueObject\CancellationPolicy;
use App\Domain\Booking\ValueObject\ResourceId;
use App\Domain\Booking\ValueObject\TimeSlot;
use PHPUnit\Framework\TestCase;

final class BookingTest extends TestCase
{
    private function booking(
        string $start = '2026-07-10 10:00',
        string $end = '2026-07-10 11:00',
        string $requestedAt = '2026-07-01 09:00',
        bool $waitlisted = false,
    ): Booking {
        return Booking::request(
            BookingId::generate(),
            ResourceId::generate(),
            AttendeeId::generate(),
            TimeSlot::create(new \DateTimeImmutable($start), new \DateTimeImmutable($end)),
            new \DateTimeImmutable($requestedAt),
            $waitlisted,
        );
    }

    public function test_a_new_booking_starts_pending(): void
    {
        self::assertSame(BookingStatus::Pending, $this->booking()->status());
    }

    public function test_nominal_lifecycle_pending_confirmed_completed(): void
    {
        $booking = $this->booking();

        $booking->confirm();
        self::assertSame(BookingStatus::Confirmed, $booking->status());

        $booking->complete();
        self::assertSame(BookingStatus::Completed, $booking->status());
    }

    public function test_pending_booking_can_expire(): void
    {
        $booking = $this->booking();

        $booking->expire();

        self::assertSame(BookingStatus::Expired, $booking->status());
    }

    public function test_cancelling_more_than_24h_before_is_free(): void
    {
        $booking = $this->booking(start: '2026-07-10 10:00');
        $booking->confirm();

        $booking->cancel(CancellationPolicy::default(), new \DateTimeImmutable('2026-07-08 10:00'));

        self::assertSame(BookingStatus::Cancelled, $booking->status());
    }

    public function test_cancelling_within_24h_incurs_a_penalty(): void
    {
        $booking = $this->booking(start: '2026-07-10 10:00');
        $booking->confirm();

        $booking->cancel(CancellationPolicy::default(), new \DateTimeImmutable('2026-07-09 20:00'));

        self::assertSame(BookingStatus::CancelledWithPenalty, $booking->status());
    }

    public function test_cannot_cancel_a_booking_whose_slot_has_passed(): void
    {
        $booking = $this->booking(start: '2026-07-10 10:00', end: '2026-07-10 11:00');
        $booking->confirm();

        $this->expectException(CannotCancelBookingException::class);

        $booking->cancel(CancellationPolicy::default(), new \DateTimeImmutable('2026-07-10 12:00'));
    }

    public function test_forbidden_transition_completing_a_pending_booking_throws(): void
    {
        $this->expectException(InvalidBookingTransitionException::class);

        // EN_ATTENTE -> TERMINEE est interdit.
        $this->booking()->complete();
    }

    public function test_forbidden_transition_cancelling_a_pending_booking_throws(): void
    {
        $this->expectException(InvalidBookingTransitionException::class);

        // EN_ATTENTE -> ANNULEE est interdit (l'annulation part de CONFIRMEE).
        $this->booking(start: '2026-07-10 10:00')
            ->cancel(CancellationPolicy::default(), new \DateTimeImmutable('2026-07-08 10:00'));
    }

    public function test_cannot_reconfirm_a_completed_booking(): void
    {
        $booking = $this->booking();
        $booking->confirm();
        $booking->complete();

        $this->expectException(InvalidBookingTransitionException::class);

        $booking->confirm();
    }

    public function test_a_waitlisted_booking_can_be_promoted(): void
    {
        $booking = $this->booking(waitlisted: true);

        $booking->promoteFromWaitlist();

        self::assertSame(BookingStatus::Confirmed, $booking->status());
    }

    public function test_a_non_waitlisted_booking_cannot_be_promoted(): void
    {
        $this->expectException(NotWaitlistedException::class);

        $this->booking(waitlisted: false)->promoteFromWaitlist();
    }

    public function test_expirability_depends_on_pending_status_and_delay(): void
    {
        $booking = $this->booking(requestedAt: '2026-07-01 09:00');

        // 15 min de delai : a 09:20 c'est expirable, a 09:10 non.
        self::assertTrue($booking->isExpirable(new \DateTimeImmutable('2026-07-01 09:20'), 15));
        self::assertFalse($booking->isExpirable(new \DateTimeImmutable('2026-07-01 09:10'), 15));
    }

    public function test_a_confirmed_booking_is_never_expirable(): void
    {
        $booking = $this->booking(requestedAt: '2026-07-01 09:00');
        $booking->confirm();

        self::assertFalse($booking->isExpirable(new \DateTimeImmutable('2026-07-01 12:00'), 15));
    }
}
