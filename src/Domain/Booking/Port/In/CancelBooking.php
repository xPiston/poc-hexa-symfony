<?php

declare(strict_types=1);

namespace App\Domain\Booking\Port\In;

use App\Domain\Booking\Port\In\Command\CancelBookingCommand;
use App\Domain\Booking\Port\In\Result\CancellationResult;

interface CancelBooking
{
    public function handle(CancelBookingCommand $command): CancellationResult;
}
