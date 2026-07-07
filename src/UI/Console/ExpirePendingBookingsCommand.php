<?php

declare(strict_types=1);

namespace App\UI\Console;

use App\Domain\Booking\Port\In\ExpirePendingBookings;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Console\Input\InputInterface;

/**
 * Adapter entrant NON-HTTP : la CLI/scheduler. Elle declenche EXACTEMENT le
 * meme port entrant (ExpirePendingBookings) que dans la version Laravel.
 */
#[AsCommand(
    name: 'booking:expire-pending',
    description: 'Expire les reservations restees EN_ATTENTE au-dela du delai configure.',
)]
final class ExpirePendingBookingsCommand extends Command
{
    public function __construct(private readonly ExpirePendingBookings $useCase)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $result = $this->useCase->handle();

        (new SymfonyStyle($input, $output))
            ->success(sprintf('%d reservation(s) expiree(s).', $result->expiredCount));

        return Command::SUCCESS;
    }
}
