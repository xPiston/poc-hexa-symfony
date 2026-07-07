<?php

declare(strict_types=1);

namespace App\Domain\Booking\Port\Out;

use App\Domain\Booking\Entity\Booking;

/**
 * Port sortant : notification du participant.
 *
 * Le domaine exprime QUOI notifier (rappel de creneau, promotion depuis la
 * liste d'attente), jamais COMMENT (email, SMS, push, log...). Le canal reel
 * est un detail d'infrastructure.
 *
 * Deux implementations dans le POC : MailNotifier (via MailHog) et LogNotifier
 * (fake de demo/dev) -> port interchangeable.
 */
interface Notifier
{
    /**
     * Rappel envoye a l'approche du creneau (regle : -1h).
     */
    public function remindUpcoming(Booking $booking): void;

    /**
     * Notification de promotion automatique depuis la liste d'attente.
     */
    public function notifyWaitlistPromotion(Booking $booking): void;
}
