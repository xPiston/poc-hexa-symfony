<?php

declare(strict_types=1);

namespace App\Application\Booking\ConfirmBooking;

use App\Application\Booking\Exception\BookingNotFoundException;
use App\Application\Booking\Exception\ResourceNotFoundException;
use App\Domain\Booking\Entity\Booking;
use App\Domain\Booking\Exception\OverlappingBookingException;
use App\Domain\Booking\Port\In\Command\ConfirmBookingCommand;
use App\Domain\Booking\Port\In\ConfirmBooking;
use App\Domain\Booking\Port\In\Result\BookingResult;
use App\Domain\Booking\Port\Out\BookingRepository;
use App\Domain\Booking\Port\Out\ResourceRepository;
use App\Domain\Booking\Service\SlotAvailabilityChecker;
use App\Domain\Booking\ValueObject\BookingId;

/**
 * Use case ConfirmBooking (EN_ATTENTE -> CONFIRMEE).
 *
 * La disponibilite est RE-VERIFIEE au moment de la confirmation : une creation
 * ne pose qu'un "hold" EN_ATTENTE qui ne consomme pas la capacite. Deux
 * personnes peuvent donc tenir le meme creneau ; la premiere qui confirme
 * gagne, la seconde recoit OverlappingBookingException. C'est un modele
 * optimiste, realiste et entierement teste.
 */
final readonly class ConfirmBookingHandler implements ConfirmBooking
{
    public function __construct(
        private BookingRepository $bookings,
        private ResourceRepository $resources,
        private SlotAvailabilityChecker $availability,
    ) {
    }

    public function handle(ConfirmBookingCommand $command): BookingResult
    {
        $bookingId = BookingId::fromString($command->bookingId);

        $booking = $this->bookings->ofId($bookingId)
            ?? throw BookingNotFoundException::withId($bookingId);

        $resource = $this->resources->ofId($booking->resourceId())
            ?? throw ResourceNotFoundException::withId($booking->resourceId());

        // Reservations concurrentes sur le creneau, en excluant la reservation
        // que l'on est justement en train de confirmer.
        $others = array_values(array_filter(
            $this->bookings->overlapping($booking->resourceId(), $booking->slot()),
            static fn (Booking $b): bool => ! $b->id()->equals($bookingId),
        ));

        if (! $this->availability->isAvailable($resource, $booking->slot(), $others)) {
            throw OverlappingBookingException::on($booking->resourceId(), $booking->slot());
        }

        $booking->confirm();
        $this->bookings->save($booking);

        return BookingResult::fromBooking($booking);
    }
}
