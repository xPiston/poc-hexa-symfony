<?php

declare(strict_types=1);

namespace App\Domain\Booking\ValueObject;

use App\Domain\Booking\Exception\BookingInThePastException;
use App\Domain\Booking\Exception\BookingTooFarInAdvanceException;
use App\Domain\Booking\Exception\InvalidBookingDurationException;

/**
 * Regles de VALIDITE d'un creneau a la reservation, regroupees en un seul
 * Value Object parametrable (au lieu de constantes disseminees).
 *
 *  - duree minimale / maximale
 *  - horizon maximal de reservation (X jours a l'avance)
 *  - delai d'expiration d'une reservation restee EN_ATTENTE
 *
 * `assertBookable()` applique le principe fail-fast : la premiere regle violee
 * leve son exception metier dediee. On ne renvoie pas une liste d'erreurs ici
 * car c'est un invariant de domaine, pas une validation de formulaire (ca,
 * c'est le role des Form Requests cote adapter HTTP).
 */
final class BookingConstraints
{
    private function __construct(
        public readonly int $minDurationMinutes,
        public readonly int $maxDurationMinutes,
        public readonly int $maxDaysAhead,
        public readonly int $pendingExpirationMinutes,
    ) {
    }

    public static function create(
        int $minDurationMinutes,
        int $maxDurationMinutes,
        int $maxDaysAhead,
        int $pendingExpirationMinutes,
    ): self {
        return new self(
            $minDurationMinutes,
            $maxDurationMinutes,
            $maxDaysAhead,
            $pendingExpirationMinutes,
        );
    }

    /**
     * Valeurs par defaut du POC : 15 min a 8h, 30 jours a l'avance,
     * expiration des reservations non confirmees au bout de 15 min.
     */
    public static function default(): self
    {
        return new self(
            minDurationMinutes: 15,
            maxDurationMinutes: 8 * 60,
            maxDaysAhead: 30,
            pendingExpirationMinutes: 15,
        );
    }

    public function assertBookable(TimeSlot $slot, \DateTimeImmutable $now): void
    {
        if ($slot->isInPast($now)) {
            throw BookingInThePastException::forSlot($slot, $now);
        }

        $latestStart = $now->add(new \DateInterval(sprintf('P%dD', $this->maxDaysAhead)));
        if ($slot->start > $latestStart) {
            throw BookingTooFarInAdvanceException::forSlot($slot, $this->maxDaysAhead);
        }

        $duration = $slot->durationInMinutes();
        if ($duration < $this->minDurationMinutes) {
            throw InvalidBookingDurationException::tooShort($duration, $this->minDurationMinutes);
        }
        if ($duration > $this->maxDurationMinutes) {
            throw InvalidBookingDurationException::tooLong($duration, $this->maxDurationMinutes);
        }
    }
}
