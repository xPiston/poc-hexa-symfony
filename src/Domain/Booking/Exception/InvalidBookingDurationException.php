<?php

declare(strict_types=1);

namespace App\Domain\Booking\Exception;

use App\Domain\Shared\Exception\DomainException;

final class InvalidBookingDurationException extends DomainException
{
    public static function tooShort(int $actualMinutes, int $minMinutes): self
    {
        return new self(sprintf(
            'Duree de reservation trop courte : %d min (minimum %d min).',
            $actualMinutes,
            $minMinutes,
        ));
    }

    public static function tooLong(int $actualMinutes, int $maxMinutes): self
    {
        return new self(sprintf(
            'Duree de reservation trop longue : %d min (maximum %d min).',
            $actualMinutes,
            $maxMinutes,
        ));
    }
}
