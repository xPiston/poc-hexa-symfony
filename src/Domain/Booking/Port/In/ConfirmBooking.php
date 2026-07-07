<?php

declare(strict_types=1);

namespace App\Domain\Booking\Port\In;

use App\Domain\Booking\Port\In\Command\ConfirmBookingCommand;
use App\Domain\Booking\Port\In\Result\BookingResult;

interface ConfirmBooking
{
    public function handle(ConfirmBookingCommand $command): BookingResult;
}
