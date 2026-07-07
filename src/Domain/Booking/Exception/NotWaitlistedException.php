<?php

declare(strict_types=1);

namespace App\Domain\Booking\Exception;

use App\Domain\Booking\ValueObject\BookingId;
use App\Domain\Shared\Exception\DomainException;

final class NotWaitlistedException extends DomainException
{
    public static function forBooking(BookingId $id): self
    {
        return new self(sprintf(
            'La reservation %s n\'est pas en liste d\'attente : elle ne peut pas etre promue.',
            $id->toString(),
        ));
    }
}
