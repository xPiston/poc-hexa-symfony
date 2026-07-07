<?php

declare(strict_types=1);

namespace App\Domain\Booking\Port\In;

use App\Domain\Booking\Port\In\Command\CreateBookingCommand;
use App\Domain\Booking\Port\In\Result\BookingResult;

/**
 * Port ENTRANT (driving port) : cas d'usage "creer une reservation".
 *
 * Les adapters primaires (controleur HTTP, commande Artisan) dependent de CETTE
 * interface, jamais du Handler concret. Le binding interface -> Handler se fait
 * dans DomainServiceProvider. On peut donc remplacer l'implementation sans
 * toucher aux adapters.
 */
interface CreateBooking
{
    public function handle(CreateBookingCommand $command): BookingResult;
}
