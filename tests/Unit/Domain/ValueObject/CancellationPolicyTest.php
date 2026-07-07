<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\ValueObject;

use App\Domain\Booking\ValueObject\CancellationPolicy;
use App\Domain\Booking\ValueObject\TimeSlot;
use PHPUnit\Framework\TestCase;

final class CancellationPolicyTest extends TestCase
{
    private function slotStartingAt(string $start): TimeSlot
    {
        $startAt = new \DateTimeImmutable($start);

        return TimeSlot::create($startAt, $startAt->add(new \DateInterval('PT1H')));
    }

    public function test_no_penalty_when_cancelling_well_before_threshold(): void
    {
        $policy = CancellationPolicy::default(); // 24h
        $slot = $this->slotStartingAt('2026-07-10 10:00');
        $now = new \DateTimeImmutable('2026-07-08 10:00'); // 48h avant

        self::assertFalse($policy->appliesPenalty($slot, $now));
    }

    public function test_penalty_when_cancelling_within_threshold(): void
    {
        $policy = CancellationPolicy::default(); // 24h
        $slot = $this->slotStartingAt('2026-07-10 10:00');
        $now = new \DateTimeImmutable('2026-07-09 20:00'); // 14h avant

        self::assertTrue($policy->appliesPenalty($slot, $now));
    }

    public function test_boundary_exactly_at_threshold_has_no_penalty(): void
    {
        $policy = CancellationPolicy::withThresholdHours(24);
        $slot = $this->slotStartingAt('2026-07-10 10:00');
        $now = new \DateTimeImmutable('2026-07-09 10:00'); // pile 24h avant

        // minutesUntilStart == 1440, seuil == 1440 -> 1440 < 1440 est faux -> pas de penalite.
        self::assertFalse($policy->appliesPenalty($slot, $now));
    }
}
