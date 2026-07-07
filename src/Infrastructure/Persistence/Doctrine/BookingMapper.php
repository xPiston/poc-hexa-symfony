<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine;

use App\Domain\Booking\Entity\Booking;
use App\Domain\Booking\ValueObject\AttendeeId;
use App\Domain\Booking\ValueObject\BookingId;
use App\Domain\Booking\ValueObject\BookingStatus;
use App\Domain\Booking\ValueObject\ResourceId;
use App\Domain\Booking\ValueObject\TimeSlot;
use App\Infrastructure\Persistence\Doctrine\Entity\BookingRecord;

/**
 * Couture (anti-corruption) entre le record Doctrine et l'agregat de domaine.
 * Meme role que le BookingMapper Eloquent cote Laravel : le domaine reste
 * ignorant de Doctrine, le record reste ignorant des regles metier.
 */
final class BookingMapper
{
    public function toDomain(BookingRecord $record): Booking
    {
        return Booking::reconstitute(
            BookingId::fromString($record->id),
            ResourceId::fromString($record->resourceId),
            AttendeeId::fromString($record->attendeeId),
            TimeSlot::create($record->startsAt, $record->endsAt),
            BookingStatus::from($record->status),
            $record->waitlisted,
            $record->requestedAt,
        );
    }

    public function applyToRecord(Booking $booking, BookingRecord $record): void
    {
        $record->id = $booking->id()->toString();
        $record->resourceId = $booking->resourceId()->toString();
        $record->attendeeId = $booking->attendeeId()->toString();
        $record->startsAt = $booking->slot()->start;
        $record->endsAt = $booking->slot()->end;
        $record->status = $booking->status()->value;
        $record->waitlisted = $booking->isWaitlisted();
        $record->requestedAt = $booking->requestedAt();
    }
}
