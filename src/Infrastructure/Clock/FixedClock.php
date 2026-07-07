<?php

declare(strict_types=1);

namespace App\Infrastructure\Clock;

use App\Domain\Booking\Port\Out\Clock;

/**
 * Adapter sortant : horloge FIGEE (et avancable), pour des tests deterministes.
 *
 * C'est la seconde implementation du port Clock (avec SystemClock cote prod).
 * Grace a elle, on teste l'expiration, les penalites d'annulation, le passe/
 * futur... sans jamais dependre de l'heure reelle.
 */
final class FixedClock implements Clock
{
    private \DateTimeImmutable $now;

    public function __construct(\DateTimeImmutable|string $now)
    {
        $this->now = $now instanceof \DateTimeImmutable ? $now : new \DateTimeImmutable($now);
    }

    public function now(): \DateTimeImmutable
    {
        return $this->now;
    }

    public function setTo(\DateTimeImmutable|string $now): void
    {
        $this->now = $now instanceof \DateTimeImmutable ? $now : new \DateTimeImmutable($now);
    }

    public function advance(string $interval): void
    {
        $this->now = $this->now->add(new \DateInterval($interval));
    }
}
