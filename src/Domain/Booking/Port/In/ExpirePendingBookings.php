<?php

declare(strict_types=1);

namespace App\Domain\Booking\Port\In;

use App\Domain\Booking\Port\In\Result\ExpirationResult;

/**
 * Port entrant declenche par un adapter secondaire non-HTTP : le SCHEDULER
 * (commande Artisan booking:expire-pending). Meme use case, adapter different :
 * c'est la demonstration "un use case, plusieurs adapters entrants".
 */
interface ExpirePendingBookings
{
    public function handle(): ExpirationResult;
}
