<?php

declare(strict_types=1);

namespace App\Domain\Booking\Exception;

use App\Domain\Booking\ValueObject\TimeSlot;
use App\Domain\Shared\Exception\DomainException;

final class BookingInThePastException extends DomainException
{
    public static function forSlot(TimeSlot $slot, \DateTimeImmutable $now): self
    {
        return new self(sprintf(
            'Impossible de reserver dans le passe : le creneau debute a %s alors qu\'il est %s.',
            $slot->start->format(\DateTimeInterface::ATOM),
            $now->format(\DateTimeInterface::ATOM),
        ));
    }
}
