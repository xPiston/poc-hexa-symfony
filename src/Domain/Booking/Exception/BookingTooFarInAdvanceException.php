<?php

declare(strict_types=1);

namespace App\Domain\Booking\Exception;

use App\Domain\Booking\ValueObject\TimeSlot;
use App\Domain\Shared\Exception\DomainException;

final class BookingTooFarInAdvanceException extends DomainException
{
    public static function forSlot(TimeSlot $slot, int $maxDaysAhead): self
    {
        return new self(sprintf(
            'Impossible de reserver a plus de %d jour(s) : le creneau debute a %s.',
            $maxDaysAhead,
            $slot->start->format(\DateTimeInterface::ATOM),
        ));
    }
}
