<?php

declare(strict_types=1);

namespace App\Domain\Booking\ValueObject;

/**
 * Machine a etats de la reservation.
 *
 *   EN_ATTENTE --> CONFIRMEE --> TERMINEE
 *   EN_ATTENTE --> CONFIRMEE --> ANNULEE | ANNULEE_AVEC_PENALITE
 *   EN_ATTENTE --> EXPIREE   (si non confirmee a temps)
 *
 * Les transitions AUTORISEES sont declarees une seule fois, ici. Tout le reste
 * est interdit et leve InvalidBookingTransitionException (voir Booking).
 *
 * Un enum est le support ideal : ferme (impossible d'inventer un statut), value
 * stable pour la persistance, et immuable par construction.
 */
enum BookingStatus: string
{
    case Pending = 'EN_ATTENTE';
    case Confirmed = 'CONFIRMEE';
    case Completed = 'TERMINEE';
    case Cancelled = 'ANNULEE';
    case CancelledWithPenalty = 'ANNULEE_AVEC_PENALITE';
    case Expired = 'EXPIREE';

    /**
     * @return list<self> etats atteignables depuis l'etat courant
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Confirmed, self::Expired],
            self::Confirmed => [self::Completed, self::Cancelled, self::CancelledWithPenalty],
            self::Completed,
            self::Cancelled,
            self::CancelledWithPenalty,
            self::Expired => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    /**
     * Etat terminal : plus aucune transition possible.
     */
    public function isFinal(): bool
    {
        return $this->allowedTransitions() === [];
    }

    public function isCancelled(): bool
    {
        return $this === self::Cancelled || $this === self::CancelledWithPenalty;
    }
}
