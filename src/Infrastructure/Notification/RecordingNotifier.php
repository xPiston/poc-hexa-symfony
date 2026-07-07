<?php

declare(strict_types=1);

namespace App\Infrastructure\Notification;

use App\Domain\Booking\Entity\Booking;
use App\Domain\Booking\Port\Out\Notifier;

/**
 * Adapter sortant : Notifier qui ENREGISTRE les notifications au lieu de les
 * envoyer. Sert de "fake" pour les tests d'application (on assert que la bonne
 * notification a ete emise) et de double neutre en dev.
 *
 * MailNotifier (MailHog) et LogNotifier arriveront au checkpoint 3 : trois
 * implementations d'un meme port, choisies par configuration.
 */
final class RecordingNotifier implements Notifier
{
    /** @var list<string> BookingId des rappels emis */
    private array $reminders = [];

    /** @var list<string> BookingId des promotions notifiees */
    private array $promotions = [];

    public function remindUpcoming(Booking $booking): void
    {
        $this->reminders[] = $booking->id()->toString();
    }

    public function notifyWaitlistPromotion(Booking $booking): void
    {
        $this->promotions[] = $booking->id()->toString();
    }

    /** @return list<string> */
    public function reminders(): array
    {
        return $this->reminders;
    }

    /** @return list<string> */
    public function promotions(): array
    {
        return $this->promotions;
    }
}
