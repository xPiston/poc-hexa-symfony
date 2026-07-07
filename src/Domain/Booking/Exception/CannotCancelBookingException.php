<?php

declare(strict_types=1);

namespace App\Domain\Booking\Exception;

use App\Domain\Booking\ValueObject\BookingId;
use App\Domain\Shared\Exception\DomainException;

final class CannotCancelBookingException extends DomainException
{
    public static function alreadyPast(BookingId $id): self
    {
        return new self(sprintf(
            'Impossible d\'annuler la reservation %s : son creneau est deja passe ou termine.',
            $id->toString(),
        ));
    }
}
