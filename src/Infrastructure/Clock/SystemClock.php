<?php

declare(strict_types=1);

namespace App\Infrastructure\Clock;

use App\Domain\Booking\Port\Out\Clock;

/**
 * Adapter sortant : horloge systeme reelle (production).
 * Seconde implementation du port Clock, aux cotes de FixedClock (tests).
 */
final class SystemClock implements Clock
{
    public function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('now');
    }
}
