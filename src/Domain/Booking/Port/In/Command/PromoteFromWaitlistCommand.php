<?php

declare(strict_types=1);

namespace App\Domain\Booking\Port\In\Command;

/**
 * Demande de promotion de la liste d'attente sur une ressource pour un creneau
 * qui vient de se liberer.
 */
final readonly class PromoteFromWaitlistCommand
{
    public function __construct(
        public string $resourceId,
        public string $startsAt,
        public string $endsAt,
    ) {
    }
}
