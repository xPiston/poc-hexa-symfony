<?php

declare(strict_types=1);

namespace App\Domain\Booking\Port\In\Command;

final readonly class ConfirmBookingCommand
{
    public function __construct(
        public string $bookingId,
    ) {
    }
}
