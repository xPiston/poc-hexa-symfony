<?php

declare(strict_types=1);

namespace App\Application\Booking\CancelBooking;

use App\Application\Booking\Exception\BookingNotFoundException;
use App\Domain\Booking\Port\In\CancelBooking;
use App\Domain\Booking\Port\In\Command\CancelBookingCommand;
use App\Domain\Booking\Port\In\Command\PromoteFromWaitlistCommand;
use App\Domain\Booking\Port\In\PromoteFromWaitlist;
use App\Domain\Booking\Port\In\Result\CancellationResult;
use App\Domain\Booking\Port\Out\BookingRepository;
use App\Domain\Booking\Port\Out\Clock;
use App\Domain\Booking\ValueObject\BookingId;
use App\Domain\Booking\ValueObject\BookingStatus;
use App\Domain\Booking\ValueObject\CancellationPolicy;

/**
 * Use case CancelBooking.
 *
 * Compose un autre use case : apres une annulation reussie, il declenche
 * automatiquement la promotion de la liste d'attente via le PORT ENTRANT
 * PromoteFromWaitlist (et non le Handler concret) -> les use cases se composent
 * par leurs interfaces, exactement comme les adapters.
 */
final readonly class CancelBookingHandler implements CancelBooking
{
    public function __construct(
        private BookingRepository $bookings,
        private PromoteFromWaitlist $promoteFromWaitlist,
        private Clock $clock,
        private CancellationPolicy $policy,
    ) {
    }

    public function handle(CancelBookingCommand $command): CancellationResult
    {
        $now = $this->clock->now();
        $bookingId = BookingId::fromString($command->bookingId);

        $booking = $this->bookings->ofId($bookingId)
            ?? throw BookingNotFoundException::withId($bookingId);

        // Peut lever CannotCancelBookingException / InvalidBookingTransitionException.
        $booking->cancel($this->policy, $now);
        $this->bookings->save($booking);

        // Une place vient de se liberer -> tentative de promotion automatique.
        $promotion = $this->promoteFromWaitlist->handle(new PromoteFromWaitlistCommand(
            $booking->resourceId()->toString(),
            $booking->slot()->start->format(\DateTimeInterface::ATOM),
            $booking->slot()->end->format(\DateTimeInterface::ATOM),
        ));

        return new CancellationResult(
            bookingId: $booking->id()->toString(),
            status: $booking->status()->value,
            penaltyApplied: $booking->status() === BookingStatus::CancelledWithPenalty,
            promotedBookingId: $promotion->promotedBookingId,
        );
    }
}
