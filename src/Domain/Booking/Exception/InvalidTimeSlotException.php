<?php

declare(strict_types=1);

namespace App\Domain\Booking\Exception;

use App\Domain\Shared\Exception\DomainException;

final class InvalidTimeSlotException extends DomainException
{
    public static function endBeforeStart(\DateTimeImmutable $start, \DateTimeImmutable $end): self
    {
        return new self(sprintf(
            'La fin du creneau (%s) doit etre strictement posterieure a son debut (%s).',
            $end->format(\DateTimeInterface::ATOM),
            $start->format(\DateTimeInterface::ATOM),
        ));
    }
}
