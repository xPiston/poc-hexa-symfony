<?php

declare(strict_types=1);

namespace App\Application\Booking\CreateBooking;

use App\Application\Booking\Exception\ResourceNotFoundException;
use App\Domain\Booking\Entity\Booking;
use App\Domain\Booking\Exception\OverlappingBookingException;
use App\Domain\Booking\Port\In\Command\CreateBookingCommand;
use App\Domain\Booking\Port\In\CreateBooking;
use App\Domain\Booking\Port\In\Result\BookingResult;
use App\Domain\Booking\Port\Out\BookingRepository;
use App\Domain\Booking\Port\Out\Clock;
use App\Domain\Booking\Port\Out\ResourceRepository;
use App\Domain\Booking\Service\SlotAvailabilityChecker;
use App\Domain\Booking\ValueObject\AttendeeId;
use App\Domain\Booking\ValueObject\BookingConstraints;
use App\Domain\Booking\ValueObject\BookingId;
use App\Domain\Booking\ValueObject\ResourceId;
use App\Domain\Booking\ValueObject\TimeSlot;

/**
 * Use case CreateBooking.
 *
 * Ce Handler ORCHESTRE le domaine, il ne contient pas de regle metier lui-meme :
 *  - il lit le temps via le port Clock (jamais new DateTimeImmutable),
 *  - il delegue la validite du creneau a BookingConstraints,
 *  - il delegue la disponibilite a SlotAvailabilityChecker,
 *  - il persiste via le port BookingRepository.
 *
 * Toutes ses dependances sont des INTERFACES (ports) : il est totalement
 * decouple de PostgreSQL, de Laravel, du canal de notification, etc.
 *
 * Regle de creation : une reservation nait EN_ATTENTE (un "hold"). Elle devra
 * etre confirmee (ConfirmBooking) sous peine d'expiration (ExpirePendingBookings).
 */
final readonly class CreateBookingHandler implements CreateBooking
{
    public function __construct(
        private BookingRepository $bookings,
        private ResourceRepository $resources,
        private SlotAvailabilityChecker $availability,
        private Clock $clock,
        private BookingConstraints $constraints,
    ) {
    }

    public function handle(CreateBookingCommand $command): BookingResult
    {
        $now = $this->clock->now();

        $resourceId = ResourceId::fromString($command->resourceId);
        $attendeeId = AttendeeId::fromString($command->attendeeId);
        $slot = TimeSlot::create(
            new \DateTimeImmutable($command->startsAt),
            new \DateTimeImmutable($command->endsAt),
        );

        $resource = $this->resources->ofId($resourceId)
            ?? throw ResourceNotFoundException::withId($resourceId);

        // Invariants de creation (passe, horizon, duree) : peut lever une
        // exception metier dediee, remontee telle quelle a l'adapter.
        $this->constraints->assertBookable($slot, $now);

        $existing = $this->bookings->overlapping($resourceId, $slot);
        $isAvailable = $this->availability->isAvailable($resource, $slot, $existing);

        if (! $isAvailable && ! $command->joinWaitlistIfFull) {
            throw OverlappingBookingException::on($resourceId, $slot);
        }

        $booking = Booking::request(
            BookingId::generate(),
            $resourceId,
            $attendeeId,
            $slot,
            $now,
            waitlisted: ! $isAvailable,
        );

        $this->bookings->save($booking);

        return BookingResult::fromBooking($booking);
    }
}
