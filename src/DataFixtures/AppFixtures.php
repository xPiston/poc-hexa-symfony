<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Domain\Booking\Entity\Booking;
use App\Domain\Booking\Port\Out\BookingRepository;
use App\Domain\Booking\ValueObject\AttendeeId;
use App\Domain\Booking\ValueObject\BookingId;
use App\Domain\Booking\ValueObject\ResourceId;
use App\Domain\Booking\ValueObject\TimeSlot;
use App\Infrastructure\Persistence\Doctrine\Entity\ResourceRecord;
use App\Infrastructure\Persistence\Doctrine\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Uid\Uuid;

/**
 * Donnees de demo (equivalent des seeders Laravel). Les reservations sont
 * creees VIA LE DOMAINE (entites + repository), pas par insertion brute.
 *
 * Comptes de demo (mot de passe "password") : alice/bob/carol@booking.test
 */
final class AppFixtures extends Fixture
{
    public function __construct(
        private readonly BookingRepository $bookings,
        private readonly UserPasswordHasherInterface $hasher,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $resources = [];
        foreach ([
            ['Salle Everest', 1],
            ['Salle Mont-Blanc', 1],
            ['Salle Kilimandjaro', 1],
            ['Espace Coworking (open space)', 4],
        ] as [$name, $capacity]) {
            $record = new ResourceRecord();
            $record->id = Uuid::v4()->toRfc4122();
            $record->name = $name;
            $record->capacity = $capacity;
            $manager->persist($record);
            $resources[] = $record;
        }

        $users = [];
        foreach ([
            ['Alice Martin', 'alice@booking.test'],
            ['Bob Durand', 'bob@booking.test'],
            ['Carol Nguyen', 'carol@booking.test'],
        ] as [$name, $email]) {
            $user = new User();
            $user->id = Uuid::v4()->toRfc4122();
            $user->attendeeId = Uuid::v4()->toRfc4122();
            $user->email = $email;
            $user->name = $name;
            $user->password = $this->hasher->hashPassword($user, 'password');
            $manager->persist($user);
            $users[] = $user;
        }

        $manager->flush();

        $everest = ResourceId::fromString($resources[0]->id);
        $montBlanc = ResourceId::fromString($resources[1]->id);
        $alice = AttendeeId::fromString($users[0]->attendeeId);
        $bob = AttendeeId::fromString($users[1]->attendeeId);

        $today = new \DateTimeImmutable('today');
        $requestedAt = $today->modify('-2 days');

        foreach ([1, 2, 3, 5] as $offset) {
            $day = $today->modify(sprintf('+%d days', $offset));
            $this->confirmed($everest, $alice, $day->setTime(9, 0), $day->setTime(10, 30), $requestedAt);
            $this->confirmed($montBlanc, $bob, $day->setTime(14, 0), $day->setTime(15, 0), $requestedAt);
        }

        // Scenario liste d'attente : Everest complet demain 11h-12h (Alice),
        // Bob en attente sur le meme creneau (demande recente pour ne pas expirer).
        $tomorrow = $today->modify('+1 day');
        $this->confirmed($everest, $alice, $tomorrow->setTime(11, 0), $tomorrow->setTime(12, 0), $requestedAt);
        $this->waitlisted($everest, $bob, $tomorrow->setTime(11, 0), $tomorrow->setTime(12, 0));
    }

    private function confirmed(ResourceId $resourceId, AttendeeId $attendeeId, \DateTimeImmutable $start, \DateTimeImmutable $end, \DateTimeImmutable $requestedAt): void
    {
        $booking = Booking::request(BookingId::generate(), $resourceId, $attendeeId, TimeSlot::create($start, $end), $requestedAt);
        $booking->confirm();
        $this->bookings->save($booking);
    }

    private function waitlisted(ResourceId $resourceId, AttendeeId $attendeeId, \DateTimeImmutable $start, \DateTimeImmutable $end): void
    {
        $this->bookings->save(Booking::request(
            BookingId::generate(),
            $resourceId,
            $attendeeId,
            TimeSlot::create($start, $end),
            new \DateTimeImmutable('now'),
            waitlisted: true,
        ));
    }
}
