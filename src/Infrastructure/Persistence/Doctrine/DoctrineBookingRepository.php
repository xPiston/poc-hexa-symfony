<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine;

use App\Domain\Booking\Entity\Booking;
use App\Domain\Booking\Port\Out\BookingRepository;
use App\Domain\Booking\ValueObject\AttendeeId;
use App\Domain\Booking\ValueObject\BookingId;
use App\Domain\Booking\ValueObject\BookingStatus;
use App\Domain\Booking\ValueObject\ResourceId;
use App\Domain\Booking\ValueObject\TimeSlot;
use App\Infrastructure\Persistence\Doctrine\Entity\BookingRecord;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Adapter sortant : implementation Doctrine/PostgreSQL du port BookingRepository.
 *
 * Interchangeable avec InMemoryBookingRepository (meme interface). C'est le
 * pendant Symfony de EloquentBookingRepository : meme contrat de domaine,
 * techno de persistance differente.
 */
final class DoctrineBookingRepository implements BookingRepository
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly BookingMapper $mapper,
    ) {
    }

    public function save(Booking $booking): void
    {
        $record = $this->em->find(BookingRecord::class, $booking->id()->toString()) ?? new BookingRecord();
        $this->mapper->applyToRecord($booking, $record);
        $this->em->persist($record);
        $this->em->flush();
    }

    public function ofId(BookingId $id): ?Booking
    {
        $record = $this->em->find(BookingRecord::class, $id->toString());

        return $record instanceof BookingRecord ? $this->mapper->toDomain($record) : null;
    }

    public function overlapping(ResourceId $resourceId, TimeSlot $slot): array
    {
        // Chevauchement demi-ouvert : starts_at < slot.end ET ends_at > slot.start.
        $records = $this->query()
            ->where('b.resourceId = :rid')
            ->andWhere('b.startsAt < :end')
            ->andWhere('b.endsAt > :start')
            ->setParameter('rid', $resourceId->toString())
            ->setParameter('start', $slot->start)
            ->setParameter('end', $slot->end)
            ->getQuery()->getResult();

        return $this->mapMany($records);
    }

    public function confirmedForResource(ResourceId $resourceId): array
    {
        $records = $this->query()
            ->where('b.resourceId = :rid')
            ->andWhere('b.status = :status')
            ->setParameter('rid', $resourceId->toString())
            ->setParameter('status', BookingStatus::Confirmed->value)
            ->getQuery()->getResult();

        return $this->mapMany($records);
    }

    public function waitlistedForResource(ResourceId $resourceId): array
    {
        $records = $this->query()
            ->where('b.resourceId = :rid')
            ->andWhere('b.waitlisted = true')
            ->andWhere('b.status = :status')
            ->setParameter('rid', $resourceId->toString())
            ->setParameter('status', BookingStatus::Pending->value)
            ->orderBy('b.requestedAt', 'ASC')
            ->getQuery()->getResult();

        return $this->mapMany($records);
    }

    public function pendingRequestedBefore(\DateTimeImmutable $threshold): array
    {
        $records = $this->query()
            ->where('b.status = :status')
            ->andWhere('b.requestedAt < :threshold')
            ->setParameter('status', BookingStatus::Pending->value)
            ->setParameter('threshold', $threshold)
            ->getQuery()->getResult();

        return $this->mapMany($records);
    }

    public function forAttendee(AttendeeId $attendeeId): array
    {
        $records = $this->query()
            ->where('b.attendeeId = :aid')
            ->setParameter('aid', $attendeeId->toString())
            ->orderBy('b.startsAt', 'ASC')
            ->getQuery()->getResult();

        return $this->mapMany($records);
    }

    private function query(): \Doctrine\ORM\QueryBuilder
    {
        return $this->em->createQueryBuilder()->select('b')->from(BookingRecord::class, 'b');
    }

    /**
     * @param array<int, BookingRecord> $records
     *
     * @return list<Booking>
     */
    private function mapMany(array $records): array
    {
        return array_map(fn (BookingRecord $r): Booking => $this->mapper->toDomain($r), array_values($records));
    }
}
