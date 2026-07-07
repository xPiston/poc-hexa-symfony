<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\ValueObject;

use App\Domain\Booking\Exception\BookingInThePastException;
use App\Domain\Booking\Exception\BookingTooFarInAdvanceException;
use App\Domain\Booking\Exception\InvalidBookingDurationException;
use App\Domain\Booking\ValueObject\BookingConstraints;
use App\Domain\Booking\ValueObject\TimeSlot;
use PHPUnit\Framework\TestCase;

final class BookingConstraintsTest extends TestCase
{
    private \DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->now = new \DateTimeImmutable('2026-07-03 09:00');
    }

    private function slot(string $start, string $end): TimeSlot
    {
        return TimeSlot::create(new \DateTimeImmutable($start), new \DateTimeImmutable($end));
    }

    public function test_a_valid_slot_passes(): void
    {
        $this->expectNotToPerformAssertions();

        BookingConstraints::default()->assertBookable(
            $this->slot('2026-07-05 10:00', '2026-07-05 11:00'),
            $this->now,
        );
    }

    public function test_it_rejects_a_slot_in_the_past(): void
    {
        $this->expectException(BookingInThePastException::class);

        BookingConstraints::default()->assertBookable(
            $this->slot('2026-07-01 10:00', '2026-07-01 11:00'),
            $this->now,
        );
    }

    public function test_it_rejects_a_slot_too_far_in_advance(): void
    {
        $this->expectException(BookingTooFarInAdvanceException::class);

        // default() autorise 30 jours ; ici +40 jours.
        BookingConstraints::default()->assertBookable(
            $this->slot('2026-08-15 10:00', '2026-08-15 11:00'),
            $this->now,
        );
    }

    public function test_it_rejects_a_slot_shorter_than_minimum(): void
    {
        $this->expectException(InvalidBookingDurationException::class);

        // 10 min < 15 min minimum.
        BookingConstraints::default()->assertBookable(
            $this->slot('2026-07-05 10:00', '2026-07-05 10:10'),
            $this->now,
        );
    }

    public function test_it_rejects_a_slot_longer_than_maximum(): void
    {
        $this->expectException(InvalidBookingDurationException::class);

        // 9h > 8h maximum.
        BookingConstraints::default()->assertBookable(
            $this->slot('2026-07-05 08:00', '2026-07-05 17:00'),
            $this->now,
        );
    }
}
