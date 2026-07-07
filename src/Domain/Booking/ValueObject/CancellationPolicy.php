<?php

declare(strict_types=1);

namespace App\Domain\Booking\ValueObject;

/**
 * Politique d'annulation : au-dela du seuil, annulation libre ; en-deca,
 * annulation AVEC PENALITE.
 *
 * On encapsule la regle "24h" dans un Value Object configurable plutot que de
 * la coder en dur, pour deux raisons :
 *  - Reutilisabilite : un cabinet medical voudra 48h, un pret de materiel 2h.
 *  - Testabilite : on injecte une politique deterministe dans les tests.
 */
final class CancellationPolicy
{
    private function __construct(public readonly int $penaltyThresholdMinutes)
    {
    }

    public static function withThresholdHours(int $hours): self
    {
        return new self($hours * 60);
    }

    /**
     * Politique par defaut du POC : penalite si annulation a moins de 24h.
     */
    public static function default(): self
    {
        return self::withThresholdHours(24);
    }

    /**
     * Une penalite s'applique si le creneau debute dans MOINS que le seuil.
     */
    public function appliesPenalty(TimeSlot $slot, \DateTimeImmutable $now): bool
    {
        return $slot->minutesUntilStart($now) < $this->penaltyThresholdMinutes;
    }
}
