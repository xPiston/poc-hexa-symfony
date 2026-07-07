<?php

declare(strict_types=1);

namespace App\Domain\Booking\Port\In\Result;

final readonly class CancellationResult
{
    public function __construct(
        public string $bookingId,
        public string $status,
        public bool $penaltyApplied,
        public ?string $promotedBookingId,
    ) {
    }
}
