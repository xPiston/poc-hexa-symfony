<?php

declare(strict_types=1);

namespace App\Application\Booking\PromoteFromWaitlist;

use App\Application\Booking\Exception\ResourceNotFoundException;
use App\Domain\Booking\Port\In\Command\PromoteFromWaitlistCommand;
use App\Domain\Booking\Port\In\PromoteFromWaitlist;
use App\Domain\Booking\Port\In\Result\PromotionResult;
use App\Domain\Booking\Port\Out\BookingRepository;
use App\Domain\Booking\Port\Out\Notifier;
use App\Domain\Booking\Port\Out\ResourceRepository;
use App\Domain\Booking\Service\WaitlistPromotionService;
use App\Domain\Booking\ValueObject\ResourceId;
use App\Domain\Booking\ValueObject\TimeSlot;

/**
 * Use case PromoteFromWaitlist.
 *
 * Orchestre le service de domaine WaitlistPromotionService (qui, lui, est pur
 * et ne fait aucun effet de bord) puis realise les effets de bord techniques :
 * persistance de la reservation promue + notification via le port Notifier.
 *
 * Sert a la fois de use case autonome ET d'etape declenchee par CancelBooking.
 */
final readonly class PromoteFromWaitlistHandler implements PromoteFromWaitlist
{
    public function __construct(
        private BookingRepository $bookings,
        private ResourceRepository $resources,
        private WaitlistPromotionService $promotion,
        private Notifier $notifier,
    ) {
    }

    public function handle(PromoteFromWaitlistCommand $command): PromotionResult
    {
        $resourceId = ResourceId::fromString($command->resourceId);
        $freedSlot = TimeSlot::create(
            new \DateTimeImmutable($command->startsAt),
            new \DateTimeImmutable($command->endsAt),
        );

        $resource = $this->resources->ofId($resourceId)
            ?? throw ResourceNotFoundException::withId($resourceId);

        $promoted = $this->promotion->promoteNext(
            $resource,
            $freedSlot,
            confirmedBookings: $this->bookings->confirmedForResource($resourceId),
            waitlistedBookings: $this->bookings->waitlistedForResource($resourceId),
        );

        if ($promoted === null) {
            return new PromotionResult(null);
        }

        $this->bookings->save($promoted);
        $this->notifier->notifyWaitlistPromotion($promoted);

        return new PromotionResult($promoted->id()->toString());
    }
}
