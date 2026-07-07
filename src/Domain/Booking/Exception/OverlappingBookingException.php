<?php

declare(strict_types=1);

namespace App\Domain\Booking\Exception;

use App\Domain\Booking\ValueObject\ResourceId;
use App\Domain\Booking\ValueObject\TimeSlot;
use App\Domain\Shared\Exception\DomainException;

/**
 * Levee quand la ressource n'a plus de capacite disponible sur le creneau
 * demande (chevauchement avec des reservations confirmees au-dela de la
 * capacite). C'est le signal qui declenche la proposition de LISTE D'ATTENTE
 * cote application.
 */
final class OverlappingBookingException extends DomainException
{
    public static function on(ResourceId $resourceId, TimeSlot $slot): self
    {
        return new self(sprintf(
            'La ressource %s est complete sur le creneau %s -> %s.',
            $resourceId->toString(),
            $slot->start->format(\DateTimeInterface::ATOM),
            $slot->end->format(\DateTimeInterface::ATOM),
        ));
    }
}
