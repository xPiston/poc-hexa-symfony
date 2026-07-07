<?php

declare(strict_types=1);

namespace App\Domain\Booking\Exception;

use App\Domain\Booking\ValueObject\BookingStatus;
use App\Domain\Shared\Exception\DomainException;

/**
 * Coeur de la machine a etats : toute transition non autorisee explicitement
 * leve cette exception. Elle rend IMPOSSIBLE de faire passer une reservation
 * de TERMINEE a CONFIRMEE, d'annuler une reservation en attente, etc.
 */
final class InvalidBookingTransitionException extends DomainException
{
    public static function between(BookingStatus $from, BookingStatus $to): self
    {
        return new self(sprintf(
            'Transition interdite : %s -> %s.',
            $from->value,
            $to->value,
        ));
    }
}
