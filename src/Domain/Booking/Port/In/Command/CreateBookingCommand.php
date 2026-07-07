<?php

declare(strict_types=1);

namespace App\Domain\Booking\Port\In\Command;

/**
 * Message d'entree du use case CreateBooking.
 *
 * Volontairement en SCALAIRES (string/bool) : c'est un contrat neutre que
 * n'importe quel adapter primaire (controleur HTTP, commande Artisan) peut
 * construire sans connaitre les Value Objects du domaine. C'est le Handler qui
 * traduit ces scalaires en VOs et fait respecter les invariants.
 */
final readonly class CreateBookingCommand
{
    public function __construct(
        public string $resourceId,
        public string $attendeeId,
        public string $startsAt,
        public string $endsAt,
        public bool $joinWaitlistIfFull = false,
    ) {
    }
}
