<?php

declare(strict_types=1);

namespace App\UI\Console;

use App\Domain\Booking\Port\In\Command\CreateBookingCommand as CreateBookingMessage;
use App\Domain\Booking\Port\In\CreateBooking;
use App\Domain\Shared\Exception\DomainException;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * SECOND adapter entrant pour le MEME use case que le POST /api/bookings.
 * Preuve directe : "un use case, deux adapters entrants" (HTTP + CLI).
 */
#[AsCommand(
    name: 'booking:create',
    description: 'Cree une reservation via le use case CreateBooking (adapter CLI).',
)]
final class CreateBookingCommand
{
    public function __construct(private readonly CreateBooking $useCase)
    {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument(description: 'UUID de la ressource')]
        string $resource,
        #[Argument(description: 'UUID du participant')]
        string $attendee,
        #[Argument(description: 'Debut ISO 8601 (ex: 2026-07-10T10:00:00)')]
        string $start,
        #[Argument(description: 'Fin ISO 8601')]
        string $end,
        #[Option(description: 'S\'inscrire en liste d\'attente si complet')]
        bool $waitlist = false,
    ): int {
        try {
            $result = $this->useCase->handle(new CreateBookingMessage(
                resourceId: $resource,
                attendeeId: $attendee,
                startsAt: $start,
                endsAt: $end,
                joinWaitlistIfFull: $waitlist,
            ));
        } catch (DomainException $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        $io->success(sprintf(
            'Reservation %s creee (statut %s%s).',
            $result->bookingId,
            $result->status,
            $result->waitlisted ? ', liste d\'attente' : '',
        ));

        return Command::SUCCESS;
    }
}
