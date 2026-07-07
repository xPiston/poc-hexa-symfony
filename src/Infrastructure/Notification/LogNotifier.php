<?php

declare(strict_types=1);

namespace App\Infrastructure\Notification;

use App\Domain\Booking\Entity\Booking;
use App\Domain\Booking\Port\Out\Notifier;
use Psr\Log\LoggerInterface;

/**
 * Adapter sortant : Notifier qui ECRIT DANS LES LOGS.
 *
 * "Fake" ideal pour la demo/dev : on visualise les notifications dans
 * storage/logs sans configurer de vrai canal. Selectionne par defaut via
 * config('booking.notifier') = 'log'.
 */
final readonly class LogNotifier implements Notifier
{
    public function __construct(private LoggerInterface $logger)
    {
    }

    public function remindUpcoming(Booking $booking): void
    {
        $this->logger->info('[Booking] Rappel de creneau a venir', $this->context($booking));
    }

    public function notifyWaitlistPromotion(Booking $booking): void
    {
        $this->logger->info('[Booking] Promotion depuis la liste d\'attente', $this->context($booking));
    }

    /**
     * @return array<string, string>
     */
    private function context(Booking $booking): array
    {
        return [
            'booking_id' => $booking->id()->toString(),
            'attendee_id' => $booking->attendeeId()->toString(),
            'resource_id' => $booking->resourceId()->toString(),
            'starts_at' => $booking->slot()->start->format(\DateTimeInterface::ATOM),
        ];
    }
}
