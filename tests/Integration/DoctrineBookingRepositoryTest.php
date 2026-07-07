<?php

declare(strict_types=1);

use App\Domain\Booking\Entity\Booking;
use App\Domain\Booking\ValueObject\AttendeeId;
use App\Domain\Booking\ValueObject\BookingId;
use App\Domain\Booking\ValueObject\BookingStatus;
use App\Domain\Booking\ValueObject\ResourceId;
use App\Domain\Booking\ValueObject\TimeSlot;
use App\Infrastructure\Persistence\Doctrine\DoctrineBookingRepository;
use App\Infrastructure\Persistence\Doctrine\Entity\ResourceRecord;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Tests d'INTEGRATION : ils touchent la vraie DB via Doctrine. Ils prouvent que
 * DoctrineBookingRepository respecte le CONTRAT du port, exactement comme la
 * version InMemory et comme EloquentBookingRepository cote Laravel.
 *
 * $this->em et $this->bookings sont fournis par le beforeEach de tests/Pest.php.
 */
function persistResourceRecord(EntityManagerInterface $em, int $capacity = 1): ResourceId
{
    $id = ResourceId::generate();
    $record = new ResourceRecord();
    $record->id = $id->toString();
    $record->name = 'Salle Everest';
    $record->capacity = $capacity;
    $em->persist($record);
    $em->flush();

    return $id;
}

function slot(string $start, string $end): TimeSlot
{
    return TimeSlot::create(new DateTimeImmutable($start), new DateTimeImmutable($end));
}

function pendingBooking(ResourceId $resourceId, TimeSlot $slot, string $requestedAt = '2026-07-01 09:00', bool $waitlisted = false): Booking
{
    return Booking::request(
        BookingId::generate(),
        $resourceId,
        AttendeeId::generate(),
        $slot,
        new DateTimeImmutable($requestedAt),
        $waitlisted,
    );
}

it('resout le port sur l\'adapter Doctrine', function () {
    expect($this->bookings)->toBeInstanceOf(DoctrineBookingRepository::class);
});

it('persiste puis rehydrate fidelement une reservation', function () {
    $resourceId = persistResourceRecord($this->em);
    $booking = pendingBooking($resourceId, slot('2026-07-10 10:00', '2026-07-10 11:00'));

    $this->bookings->save($booking);
    $this->em->clear(); // vide l'unite de travail : on force une vraie relecture DB

    $loaded = $this->bookings->ofId($booking->id());

    expect($loaded)->not->toBeNull()
        ->and($loaded->status())->toBe(BookingStatus::Pending)
        ->and($loaded->resourceId()->equals($resourceId))->toBeTrue()
        ->and($loaded->slot()->equals(slot('2026-07-10 10:00', '2026-07-10 11:00')))->toBeTrue();
});

it('reflete un changement d\'etat apres re-sauvegarde', function () {
    $resourceId = persistResourceRecord($this->em);
    $booking = pendingBooking($resourceId, slot('2026-07-10 10:00', '2026-07-10 11:00'));
    $this->bookings->save($booking);

    $booking->confirm();
    $this->bookings->save($booking);
    $this->em->clear();

    expect($this->bookings->ofId($booking->id())->status())->toBe(BookingStatus::Confirmed);
});

it('ne retourne que les reservations qui chevauchent le creneau', function () {
    $resourceId = persistResourceRecord($this->em);
    $this->bookings->save(pendingBooking($resourceId, slot('2026-07-10 10:00', '2026-07-10 11:00')));
    $this->bookings->save(pendingBooking($resourceId, slot('2026-07-10 14:00', '2026-07-10 15:00')));

    $overlapping = $this->bookings->overlapping($resourceId, slot('2026-07-10 10:30', '2026-07-10 11:30'));

    expect($overlapping)->toHaveCount(1);
});

it('filtre confirmees, liste d\'attente et en-attente-expirables', function () {
    $resourceId = persistResourceRecord($this->em);

    $confirmed = pendingBooking($resourceId, slot('2026-07-10 10:00', '2026-07-10 11:00'));
    $confirmed->confirm();
    $this->bookings->save($confirmed);

    $this->bookings->save(pendingBooking($resourceId, slot('2026-07-10 10:00', '2026-07-10 11:00'), waitlisted: true));
    $this->bookings->save(pendingBooking($resourceId, slot('2026-07-12 10:00', '2026-07-12 11:00'), requestedAt: '2026-07-01 08:00'));

    expect($this->bookings->confirmedForResource($resourceId))->toHaveCount(1)
        ->and($this->bookings->waitlistedForResource($resourceId))->toHaveCount(1)
        ->and($this->bookings->pendingRequestedBefore(new DateTimeImmutable('2026-07-01 09:00')))->toHaveCount(1);
});
