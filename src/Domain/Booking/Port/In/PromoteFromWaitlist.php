<?php

declare(strict_types=1);

namespace App\Domain\Booking\Port\In;

use App\Domain\Booking\Port\In\Command\PromoteFromWaitlistCommand;
use App\Domain\Booking\Port\In\Result\PromotionResult;

interface PromoteFromWaitlist
{
    public function handle(PromoteFromWaitlistCommand $command): PromotionResult;
}
