<?php

declare(strict_types=1);

namespace App\Application\Booking\Exception;

use App\Domain\Booking\ValueObject\BookingId;

/**
 * Exception APPLICATIVE (et non de domaine) : l'absence d'un agregat en base
 * n'est pas une violation de regle metier, c'est un probleme d'orchestration /
 * de ressource introuvable. Elle vit donc dans Application, pas dans Domain.
 */
final class BookingNotFoundException extends \RuntimeException
{
    public static function withId(BookingId $id): self
    {
        return new self(sprintf('Reservation introuvable : %s.', $id->toString()));
    }
}
