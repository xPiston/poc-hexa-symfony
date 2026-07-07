<?php

declare(strict_types=1);

namespace App\Domain\Booking\Service;

use App\Domain\Booking\Entity\Booking;
use App\Domain\Booking\Entity\Resource;
use App\Domain\Booking\ValueObject\TimeSlot;

/**
 * Service de domaine : choisit et promeut la prochaine reservation en liste
 * d'attente lorsqu'une place se libere sur une ressource.
 *
 * Politique : "premier arrive, premier servi" -> on trie les demandes en
 * attente par date de demande, et on promeut la premiere qui :
 *   1. chevauche le creneau libere,
 *   2. tient dans la capacite desormais disponible.
 *
 * Le service MUTE l'agregat promu (il appelle promoteFromWaitlist) mais ne
 * declenche AUCUN effet de bord technique (pas de notification, pas de save).
 * La notification et la persistance sont orchestrees par le use case : le
 * domaine reste pur.
 */
final class WaitlistPromotionService
{
    public function __construct(
        private readonly SlotAvailabilityChecker $availabilityChecker,
    ) {
    }

    /**
     * @param list<Booking> $confirmedBookings reservations confirmees restantes sur la ressource
     * @param list<Booking> $waitlistedBookings demandes EN_ATTENTE en liste d'attente
     *
     * @return Booking|null la reservation promue (deja passee en CONFIRMEE), ou null
     */
    public function promoteNext(
        Resource $resource,
        TimeSlot $freedSlot,
        array $confirmedBookings,
        array $waitlistedBookings,
    ): ?Booking {
        usort(
            $waitlistedBookings,
            static fn (Booking $a, Booking $b): int => $a->requestedAt() <=> $b->requestedAt(),
        );

        foreach ($waitlistedBookings as $candidate) {
            if (! $candidate->slot()->overlaps($freedSlot)) {
                continue;
            }

            if ($this->availabilityChecker->isAvailable($resource, $candidate->slot(), $confirmedBookings)) {
                $candidate->promoteFromWaitlist();

                return $candidate;
            }
        }

        return null;
    }
}
