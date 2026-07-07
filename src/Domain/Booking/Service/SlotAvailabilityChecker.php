<?php

declare(strict_types=1);

namespace App\Domain\Booking\Service;

use App\Domain\Booking\Entity\Booking;
use App\Domain\Booking\Entity\Resource;
use App\Domain\Booking\ValueObject\BookingStatus;
use App\Domain\Booking\ValueObject\TimeSlot;

/**
 * Service de domaine : decide si un creneau est disponible sur une ressource.
 *
 * POURQUOI un service et pas une methode de l'entite ?
 *  - La disponibilite depend de PLUSIEURS reservations (les autres bookings de
 *    la ressource), pas d'un seul agregat. Cette logique n'appartient donc a
 *    aucune entite en particulier : c'est un "Domain Service" au sens DDD.
 *  - Il reste PUR : on lui passe les reservations existantes (fournies par le
 *    repository cote application), il ne va rien chercher lui-meme.
 *
 * Regle : disponible si le nombre de reservations CONFIRMEES qui chevauchent le
 * creneau est strictement inferieur a la capacite de la ressource.
 */
final class SlotAvailabilityChecker
{
    /**
     * @param list<Booking> $existingBookings reservations connues sur la ressource
     */
    public function isAvailable(Resource $resource, TimeSlot $slot, array $existingBookings): bool
    {
        return $this->confirmedOverlapCount($slot, $existingBookings) < $resource->capacity();
    }

    /**
     * @param list<Booking> $existingBookings
     */
    private function confirmedOverlapCount(TimeSlot $slot, array $existingBookings): int
    {
        $count = 0;

        foreach ($existingBookings as $booking) {
            if ($booking->status() === BookingStatus::Confirmed && $booking->slot()->overlaps($slot)) {
                $count++;
            }
        }

        return $count;
    }
}
