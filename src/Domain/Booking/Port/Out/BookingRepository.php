<?php

declare(strict_types=1);

namespace App\Domain\Booking\Port\Out;

use App\Domain\Booking\Entity\Booking;
use App\Domain\Booking\ValueObject\AttendeeId;
use App\Domain\Booking\ValueObject\BookingId;
use App\Domain\Booking\ValueObject\ResourceId;
use App\Domain\Booking\ValueObject\TimeSlot;

/**
 * Port sortant : persistance des reservations.
 *
 * L'interface est exprimee dans le VOCABULAIRE DU DOMAINE (Booking, TimeSlot),
 * pas dans celui d'une techno. Le domaine ignore totalement s'il y a derriere
 * du PostgreSQL, un tableau en memoire ou une API distante.
 *
 * Au moins deux implementations dans ce POC (interchangeables) :
 *   - EloquentBookingRepository (PostgreSQL, prod / integration)
 *   - InMemoryBookingRepository (tableau PHP, tests d'application ultra rapides)
 */
interface BookingRepository
{
    public function save(Booking $booking): void;

    public function ofId(BookingId $id): ?Booking;

    /**
     * Reservations (tous statuts) de la ressource dont le creneau chevauche
     * celui passe en argument. Le use case y applique la regle de capacite.
     *
     * @return list<Booking>
     */
    public function overlapping(ResourceId $resourceId, TimeSlot $slot): array;

    /**
     * Reservations confirmees restantes sur la ressource, pour recalculer la
     * disponibilite lors d'une promotion de liste d'attente.
     *
     * @return list<Booking>
     */
    public function confirmedForResource(ResourceId $resourceId): array;

    /**
     * Demandes EN_ATTENTE en liste d'attente sur la ressource.
     *
     * @return list<Booking>
     */
    public function waitlistedForResource(ResourceId $resourceId): array;

    /**
     * Reservations EN_ATTENTE demandees avant l'instant donne (candidates a
     * l'expiration par le scheduler).
     *
     * @return list<Booking>
     */
    public function pendingRequestedBefore(\DateTimeImmutable $threshold): array;

    /**
     * Toutes les reservations d'un participant (pour l'espace "mes reservations").
     *
     * @return list<Booking>
     */
    public function forAttendee(AttendeeId $attendeeId): array;
}
