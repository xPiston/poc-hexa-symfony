<?php

declare(strict_types=1);

namespace App\Domain\Booking\Port\In\Result;

final readonly class ExpirationResult
{
    public function __construct(
        public int $expiredCount,
    ) {
    }
}
