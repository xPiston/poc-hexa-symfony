<?php

declare(strict_types=1);

namespace App\Domain\Booking\Entity;

use App\Domain\Booking\Exception\CannotCancelBookingException;
use App\Domain\Booking\Exception\InvalidBookingTransitionException;
use App\Domain\Booking\Exception\NotWaitlistedException;
use App\Domain\Booking\ValueObject\AttendeeId;
use App\Domain\Booking\ValueObject\BookingId;
use App\Domain\Booking\ValueObject\BookingStatus;
use App\Domain\Booking\ValueObject\CancellationPolicy;
use App\Domain\Booking\ValueObject\ResourceId;
use App\Domain\Booking\ValueObject\TimeSlot;

/**
 * Racine d'agregat du contexte Reservation.
 *
 * C'est le SEUL objet autorise a modifier son propre statut, et il le fait
 * exclusivement via `transitionTo()`, qui consulte la machine a etats
 * (BookingStatus). Toute transition illegale echoue par exception : il est
 * donc IMPOSSIBLE de placer une reservation dans un etat incoherent.
 *
 * L'entite ne connait rien de la persistance ni de Laravel. Le repository la
 * rehydrate via `reconstitute()` et la relit via ses getters.
 */
final class Booking
{
    private function __construct(
        private readonly BookingId $id,
        private readonly ResourceId $resourceId,
        private readonly AttendeeId $attendeeId,
        private readonly TimeSlot $slot,
        private BookingStatus $status,
        private readonly bool $waitlisted,
        private readonly \DateTimeImmutable $requestedAt,
    ) {
    }

    /**
     * Cree une nouvelle demande de reservation, toujours en EN_ATTENTE.
     *
     * La validation des contraintes (passe, duree, horizon) et de la
     * disponibilite (chevauchement/capacite) est faite AVANT par le use case,
     * car elle depend d'informations exterieures a l'agregat (l'horloge et les
     * autres reservations de la ressource). L'agregat, lui, garantit ses
     * invariants internes et sa machine a etats.
     *
     * @param bool $waitlisted true si la demande entre directement en liste
     *                          d'attente (ressource complete + choix explicite)
     */
    public static function request(
        BookingId $id,
        ResourceId $resourceId,
        AttendeeId $attendeeId,
        TimeSlot $slot,
        \DateTimeImmutable $requestedAt,
        bool $waitlisted = false,
    ): self {
        return new self(
            $id,
            $resourceId,
            $attendeeId,
            $slot,
            BookingStatus::Pending,
            $waitlisted,
            $requestedAt,
        );
    }

    /**
     * Rehydrate une reservation depuis le stockage (repository). Aucune regle
     * n'est rejouee : on reconstruit un etat qui a deja ete valide.
     */
    public static function reconstitute(
        BookingId $id,
        ResourceId $resourceId,
        AttendeeId $attendeeId,
        TimeSlot $slot,
        BookingStatus $status,
        bool $waitlisted,
        \DateTimeImmutable $requestedAt,
    ): self {
        return new self($id, $resourceId, $attendeeId, $slot, $status, $waitlisted, $requestedAt);
    }

    public function confirm(): void
    {
        $this->transitionTo(BookingStatus::Confirmed);
    }

    public function expire(): void
    {
        $this->transitionTo(BookingStatus::Expired);
    }

    public function complete(): void
    {
        $this->transitionTo(BookingStatus::Completed);
    }

    /**
     * Annule la reservation. Applique la penalite selon la politique fournie.
     *
     * @throws CannotCancelBookingException      si le creneau est deja passe/termine
     * @throws InvalidBookingTransitionException si la reservation n'est pas confirmee
     */
    public function cancel(CancellationPolicy $policy, \DateTimeImmutable $now): void
    {
        if ($this->slot->hasEndedBy($now) || $this->status === BookingStatus::Completed) {
            throw CannotCancelBookingException::alreadyPast($this->id);
        }

        $target = $policy->appliesPenalty($this->slot, $now)
            ? BookingStatus::CancelledWithPenalty
            : BookingStatus::Cancelled;

        $this->transitionTo($target);
    }

    /**
     * Promeut une reservation depuis la liste d'attente (EN_ATTENTE -> CONFIRMEE).
     *
     * @throws NotWaitlistedException si la reservation n'etait pas en liste d'attente
     */
    public function promoteFromWaitlist(): void
    {
        if (! $this->waitlisted) {
            throw NotWaitlistedException::forBooking($this->id);
        }

        $this->transitionTo(BookingStatus::Confirmed);
    }

    /**
     * Une reservation EN_ATTENTE est expirable si elle n'a pas ete confirmee
     * dans le delai imparti depuis sa demande.
     */
    public function isExpirable(\DateTimeImmutable $now, int $expirationMinutes): bool
    {
        if ($this->status !== BookingStatus::Pending) {
            return false;
        }

        $deadline = $this->requestedAt->add(
            new \DateInterval(sprintf('PT%dM', $expirationMinutes)),
        );

        return $now >= $deadline;
    }

    private function transitionTo(BookingStatus $target): void
    {
        if (! $this->status->canTransitionTo($target)) {
            throw InvalidBookingTransitionException::between($this->status, $target);
        }

        $this->status = $target;
    }

    public function id(): BookingId
    {
        return $this->id;
    }

    public function resourceId(): ResourceId
    {
        return $this->resourceId;
    }

    public function attendeeId(): AttendeeId
    {
        return $this->attendeeId;
    }

    public function slot(): TimeSlot
    {
        return $this->slot;
    }

    public function status(): BookingStatus
    {
        return $this->status;
    }

    public function isWaitlisted(): bool
    {
        return $this->waitlisted;
    }

    public function isConfirmed(): bool
    {
        return $this->status === BookingStatus::Confirmed;
    }

    public function requestedAt(): \DateTimeImmutable
    {
        return $this->requestedAt;
    }
}
