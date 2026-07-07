<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\ValueObject;

use App\Domain\Booking\Exception\InvalidTimeSlotException;
use App\Domain\Booking\ValueObject\TimeSlot;
use PHPUnit\Framework\TestCase;

final class TimeSlotTest extends TestCase
{
    private function slot(string $start, string $end): TimeSlot
    {
        return TimeSlot::create(
            new \DateTimeImmutable($start),
            new \DateTimeImmutable($end),
        );
    }

    public function test_it_computes_duration_in_minutes(): void
    {
        self::assertSame(90, $this->slot('2026-07-10 10:00', '2026-07-10 11:30')->durationInMinutes());
    }

    public function test_it_rejects_an_end_before_or_equal_to_start(): void
    {
        $this->expectException(InvalidTimeSlotException::class);

        $this->slot('2026-07-10 11:00', '2026-07-10 10:00');
    }

    public function test_it_rejects_a_zero_length_slot(): void
    {
        $this->expectException(InvalidTimeSlotException::class);

        $this->slot('2026-07-10 10:00', '2026-07-10 10:00');
    }

    public function test_overlapping_slots_are_detected(): void
    {
        $a = $this->slot('2026-07-10 10:00', '2026-07-10 11:00');
        $b = $this->slot('2026-07-10 10:30', '2026-07-10 11:30');

        self::assertTrue($a->overlaps($b));
        self::assertTrue($b->overlaps($a));
    }

    public function test_adjacent_slots_do_not_overlap(): void
    {
        // Intervalle demi-ouvert : 10-11 et 11-12 se touchent mais ne se chevauchent pas.
        $a = $this->slot('2026-07-10 10:00', '2026-07-10 11:00');
        $b = $this->slot('2026-07-10 11:00', '2026-07-10 12:00');

        self::assertFalse($a->overlaps($b));
    }

    public function test_disjoint_slots_do_not_overlap(): void
    {
        $a = $this->slot('2026-07-10 10:00', '2026-07-10 11:00');
        $b = $this->slot('2026-07-10 14:00', '2026-07-10 15:00');

        self::assertFalse($a->overlaps($b));
    }

    public function test_it_knows_when_it_is_in_the_past(): void
    {
        $slot = $this->slot('2026-07-10 10:00', '2026-07-10 11:00');

        self::assertTrue($slot->isInPast(new \DateTimeImmutable('2026-07-10 10:00:01')));
        self::assertFalse($slot->isInPast(new \DateTimeImmutable('2026-07-10 09:59:59')));
    }

    public function test_minutes_until_start_is_negative_once_started(): void
    {
        $slot = $this->slot('2026-07-10 10:00', '2026-07-10 11:00');

        self::assertSame(60, $slot->minutesUntilStart(new \DateTimeImmutable('2026-07-10 09:00')));
        self::assertSame(-30, $slot->minutesUntilStart(new \DateTimeImmutable('2026-07-10 10:30')));
    }
}
