<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * Modele de persistance Doctrine (detail d'INFRASTRUCTURE).
 *
 * Equivalent Symfony du BookingModel Eloquent de la version Laravel. Il ne
 * quitte JAMAIS cette couche : un mapper le traduit vers l'agregat de domaine
 * App\Domain\...\Booking et inversement. Le domaine ignore son existence.
 */
#[ORM\Entity]
#[ORM\Table(name: 'bookings')]
#[ORM\Index(columns: ['resource_id', 'starts_at', 'ends_at'])]
#[ORM\Index(columns: ['status', 'requested_at'])]
#[ORM\Index(columns: ['attendee_id'])]
class BookingRecord
{
    #[ORM\Id]
    #[ORM\Column(type: 'string', length: 36)]
    public string $id;

    #[ORM\Column(name: 'resource_id', type: 'string', length: 36)]
    public string $resourceId;

    #[ORM\Column(name: 'attendee_id', type: 'string', length: 36)]
    public string $attendeeId;

    #[ORM\Column(name: 'starts_at', type: 'datetime_immutable')]
    public \DateTimeImmutable $startsAt;

    #[ORM\Column(name: 'ends_at', type: 'datetime_immutable')]
    public \DateTimeImmutable $endsAt;

    #[ORM\Column(type: 'string', length: 40)]
    public string $status;

    #[ORM\Column(type: 'boolean')]
    public bool $waitlisted;

    #[ORM\Column(name: 'requested_at', type: 'datetime_immutable')]
    public \DateTimeImmutable $requestedAt;
}
