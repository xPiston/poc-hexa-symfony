<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Service;

use App\Domain\Booking\Entity\Booking;
use App\Domain\Booking\Entity\Resource;
use App\Domain\Booking\Service\SlotAvailabilityChecker;
use App\Domain\Booking\ValueObject\AttendeeId;
use App\Domain\Booking\ValueObject\BookingId;
use App\Domain\Booking\ValueObject\ResourceId;
use App\Domain\Booking\ValueObject\TimeSlot;
use PHPUnit\Framework\TestCase;

final class SlotAvailabilityCheckerTest extends TestCase
{
    private SlotAvailabilityChecker $checker;
    private ResourceId $resourceId;

    protected function setUp(): void
    {
        $this->checker = new SlotAvailabilityChecker();
        $this->resourceId = ResourceId::generate();
    }

    private function slot(string $start, string $end): TimeSlot
    {
        return TimeSlot::create(new \DateTimeImmutable($start), new \DateTimeImmutable($end));
    }

    private function confirmedBooking(TimeSlot $slot): Booking
    {
        $booking = Booking::request(
            BookingId::generate(),
            $this->resourceId,
            AttendeeId::generate(),
            $slot,
            new \DateTimeImmutable('2026-07-01 09:00'),
        );
        $booking->confirm();

        return $booking;
    }

    public function test_slot_is_available_when_no_booking_overlaps(): void
    {
        $resource = Resource::create($this->resourceId, 'Salle', 1);
        $existing = [$this->confirmedBooking($this->slot('2026-07-10 14:00', '2026-07-10 15:00'))];

        self::assertTrue(
            $this->checker->isAvailable($resource, $this->slot('2026-07-10 10:00', '2026-07-10 11:00'), $existing),
        );
    }

    public function test_slot_is_unavailable_when_capacity_one_is_taken(): void
    {
        $resource = Resource::create($this->resourceId, 'Salle', 1);
        $existing = [$this->confirmedBooking($this->slot('2026-07-10 10:30', '2026-07-10 11:30'))];

        self::assertFalse(
            $this->checker->isAvailable($resource, $this->slot('2026-07-10 10:00', '2026-07-10 11:00'), $existing),
        );
    }

    public function test_pending_bookings_do_not_consume_capacity(): void
    {
        $resource = Resource::create($this->resourceId, 'Salle', 1);

        // Reservation qui chevauche mais reste EN_ATTENTE -> ne compte pas.
        $pending = Booking::request(
            BookingId::generate(),
            $this->resourceId,
            AttendeeId::generate(),
            $this->slot('2026-07-10 10:30', '2026-07-10 11:30'),
            new \DateTimeImmutable('2026-07-01 09:00'),
        );

        self::assertTrue(
            $this->checker->isAvailable($resource, $this->slot('2026-07-10 10:00', '2026-07-10 11:00'), [$pending]),
        );
    }

    public function test_capacity_greater_than_one_allows_concurrent_bookings(): void
    {
        $resource = Resource::create($this->resourceId, 'Court partage', 2);
        $slot = $this->slot('2026-07-10 10:00', '2026-07-10 11:00');

        $one = [$this->confirmedBooking($this->slot('2026-07-10 10:00', '2026-07-10 11:00'))];
        self::assertTrue($this->checker->isAvailable($resource, $slot, $one));

        $two = [
            $this->confirmedBooking($this->slot('2026-07-10 10:00', '2026-07-10 11:00')),
            $this->confirmedBooking($this->slot('2026-07-10 10:15', '2026-07-10 10:45')),
        ];
        self::assertFalse($this->checker->isAvailable($resource, $slot, $two));
    }
}
