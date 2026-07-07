<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\InMemory;

use App\Domain\Booking\Entity\Booking;
use App\Domain\Booking\Port\Out\BookingRepository;
use App\Domain\Booking\ValueObject\AttendeeId;
use App\Domain\Booking\ValueObject\BookingId;
use App\Domain\Booking\ValueObject\BookingStatus;
use App\Domain\Booking\ValueObject\ResourceId;
use App\Domain\Booking\ValueObject\TimeSlot;

/**
 * Adapter sortant : implementation du port BookingRepository en MEMOIRE.
 *
 * 100% PHP pur, aucune dependance framework -> utilisable dans les tests
 * d'application "ultra rapides" et comme preuve d'interchangeabilite face a
 * EloquentBookingRepository (meme interface, techno radicalement differente).
 */
final class InMemoryBookingRepository implements BookingRepository
{
    /** @var array<string, Booking> indexe par BookingId */
    private array $bookings = [];

    public function save(Booking $booking): void
    {
        $this->bookings[$booking->id()->toString()] = $booking;
    }

    public function ofId(BookingId $id): ?Booking
    {
        return $this->bookings[$id->toString()] ?? null;
    }

    public function overlapping(ResourceId $resourceId, TimeSlot $slot): array
    {
        return $this->filter(
            fn (Booking $b): bool => $b->resourceId()->equals($resourceId) && $b->slot()->overlaps($slot),
        );
    }

    public function confirmedForResource(ResourceId $resourceId): array
    {
        return $this->filter(
            fn (Booking $b): bool => $b->resourceId()->equals($resourceId)
                && $b->status() === BookingStatus::Confirmed,
        );
    }

    public function waitlistedForResource(ResourceId $resourceId): array
    {
        return $this->filter(
            fn (Booking $b): bool => $b->resourceId()->equals($resourceId)
                && $b->isWaitlisted()
                && $b->status() === BookingStatus::Pending,
        );
    }

    public function pendingRequestedBefore(\DateTimeImmutable $threshold): array
    {
        return $this->filter(
            fn (Booking $b): bool => $b->status() === BookingStatus::Pending
                && $b->requestedAt() < $threshold,
        );
    }

    public function forAttendee(AttendeeId $attendeeId): array
    {
        return $this->filter(
            fn (Booking $b): bool => $b->attendeeId()->equals($attendeeId),
        );
    }

    /**
     * @param callable(Booking): bool $predicate
     *
     * @return list<Booking>
     */
    private function filter(callable $predicate): array
    {
        return array_values(array_filter($this->bookings, $predicate));
    }
}
