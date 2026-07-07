<?php

declare(strict_types=1);

namespace App\Infrastructure\Notification;

use App\Domain\Booking\Entity\Booking;
use App\Domain\Booking\Port\Out\Notifier;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

/**
 * Adapter sortant : notification par email via symfony/mailer (visible dans
 * Mailpit en dev). Pendant Symfony du MailNotifier Laravel.
 *
 * Le domaine ne transporte qu'un AttendeeId (opaque) : on derive une adresse de
 * demonstration. Dans un vrai systeme, un port ContactResolver resoudrait
 * l'email a partir de l'AttendeeId.
 */
final class MailerNotifier implements Notifier
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly string $fromAddress = 'no-reply@booking.test',
    ) {
    }

    public function remindUpcoming(Booking $booking): void
    {
        $this->send(
            $booking,
            'Rappel : votre creneau approche',
            sprintf(
                'Votre reservation %s debute le %s.',
                $booking->id()->toString(),
                $booking->slot()->start->format('d/m/Y H:i'),
            ),
        );
    }

    public function notifyWaitlistPromotion(Booking $booking): void
    {
        $this->send(
            $booking,
            'Bonne nouvelle : vous etes confirme',
            sprintf(
                'Une place s\'est liberee : votre reservation %s (creneau du %s) est confirmee.',
                $booking->id()->toString(),
                $booking->slot()->start->format('d/m/Y H:i'),
            ),
        );
    }

    private function send(Booking $booking, string $subject, string $body): void
    {
        $email = (new Email())
            ->from($this->fromAddress)
            ->to(sprintf('%s@booking.test', $booking->attendeeId()->toString()))
            ->subject($subject)
            ->text($body);

        $this->mailer->send($email);
    }
}
