<?php

declare(strict_types=1);

namespace App\Domain\Booking\Port\In\Result;

use App\Domain\Booking\Entity\Booking;

/**
 * Resultat neutre d'un use case de creation/confirmation. On expose des
 * scalaires (et non l'entite Booking) pour que la couche de presentation
 * (API Resource, sortie console) ne dependent JAMAIS de l'agregat interne.
 */
final readonly class BookingResult
{
    public function __construct(
        public string $bookingId,
        public string $status,
        public bool $waitlisted,
    ) {
    }

    public static function fromBooking(Booking $booking): self
    {
        return new self(
            $booking->id()->toString(),
            $booking->status()->value,
            $booking->isWaitlisted(),
        );
    }
}
