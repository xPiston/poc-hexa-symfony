<?php

declare(strict_types=1);

namespace App\UI\Http;

use App\Domain\Booking\Entity\Booking;
use App\Domain\Booking\Entity\Resource;

/**
 * Transforme les entites de domaine en representation JSON (equivalent des
 * API Resources Laravel). La couche de presentation ne fait que LIRE le domaine.
 */
final class BookingPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function booking(Booking $booking): array
    {
        return [
            'id' => $booking->id()->toString(),
            'resource_id' => $booking->resourceId()->toString(),
            'attendee_id' => $booking->attendeeId()->toString(),
            'status' => $booking->status()->value,
            'waitlisted' => $booking->isWaitlisted(),
            'starts_at' => $booking->slot()->start->format(\DateTimeInterface::ATOM),
            'ends_at' => $booking->slot()->end->format(\DateTimeInterface::ATOM),
            'requested_at' => $booking->requestedAt()->format(\DateTimeInterface::ATOM),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function resource(Resource $resource): array
    {
        return [
            'id' => $resource->id()->toString(),
            'name' => $resource->name(),
            'capacity' => $resource->capacity(),
        ];
    }
}
