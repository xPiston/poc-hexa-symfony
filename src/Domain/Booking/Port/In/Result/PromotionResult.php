<?php

declare(strict_types=1);

namespace App\Domain\Booking\Port\In\Result;

final readonly class PromotionResult
{
    public function __construct(
        public ?string $promotedBookingId,
    ) {
    }

    public function somebodyWasPromoted(): bool
    {
        return $this->promotedBookingId !== null;
    }
}
