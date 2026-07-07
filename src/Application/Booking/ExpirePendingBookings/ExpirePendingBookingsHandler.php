<?php

declare(strict_types=1);

namespace App\Application\Booking\ExpirePendingBookings;

use App\Domain\Booking\Port\In\ExpirePendingBookings;
use App\Domain\Booking\Port\In\Result\ExpirationResult;
use App\Domain\Booking\Port\Out\BookingRepository;
use App\Domain\Booking\Port\Out\Clock;
use App\Domain\Booking\ValueObject\BookingConstraints;

/**
 * Use case ExpirePendingBookings (EN_ATTENTE -> EXPIREE).
 *
 * Declenche par un adapter entrant NON-HTTP : la commande Artisan
 * booking:expire-pending, planifiee par le scheduler. Meme coeur, adapter
 * different : c'est la preuve "un use case / plusieurs adapters entrants".
 */
final readonly class ExpirePendingBookingsHandler implements ExpirePendingBookings
{
    public function __construct(
        private BookingRepository $bookings,
        private Clock $clock,
        private BookingConstraints $constraints,
    ) {
    }

    public function handle(): ExpirationResult
    {
        $now = $this->clock->now();
        $threshold = $now->sub(
            new \DateInterval(sprintf('PT%dM', $this->constraints->pendingExpirationMinutes)),
        );

        $expired = 0;

        foreach ($this->bookings->pendingRequestedBefore($threshold) as $booking) {
            if ($booking->isExpirable($now, $this->constraints->pendingExpirationMinutes)) {
                $booking->expire();
                $this->bookings->save($booking);
                $expired++;
            }
        }

        return new ExpirationResult($expired);
    }
}
