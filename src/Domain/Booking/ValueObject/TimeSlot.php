<?php

declare(strict_types=1);

namespace App\Domain\Booking\ValueObject;

use App\Domain\Booking\Exception\InvalidTimeSlotException;

/**
 * Creneau horaire : un intervalle [start, end[ immuable.
 *
 * POURQUOI un Value Object et pas deux DateTimeImmutable balades ?
 *  - L'invariant "end > start" est garanti a la construction : un TimeSlot
 *    invalide ne peut jamais exister.
 *  - La logique de chevauchement (`overlaps`) vit AVEC la donnee, pas eparpillee
 *    dans des services. C'est le principe "Tell, don't ask".
 *  - Immuable : on ne peut pas muter un creneau apres coup (pas de setter).
 *
 * Convention d'intervalle : demi-ouvert [start, end[. Deux creneaux qui se
 * touchent (10h-11h et 11h-12h) NE se chevauchent PAS.
 */
final class TimeSlot
{
    private function __construct(
        public readonly \DateTimeImmutable $start,
        public readonly \DateTimeImmutable $end,
    ) {
    }

    public static function create(\DateTimeImmutable $start, \DateTimeImmutable $end): self
    {
        if ($end <= $start) {
            throw InvalidTimeSlotException::endBeforeStart($start, $end);
        }

        return new self($start, $end);
    }

    public function durationInMinutes(): int
    {
        return intdiv($this->end->getTimestamp() - $this->start->getTimestamp(), 60);
    }

    /**
     * Intervalle demi-ouvert : chevauchement strict.
     * [10,11[ et [11,12[ -> false. [10,11[ et [10:30,11:30[ -> true.
     */
    public function overlaps(self $other): bool
    {
        return $this->start < $other->end && $other->start < $this->end;
    }

    public function isInPast(\DateTimeImmutable $now): bool
    {
        return $this->start < $now;
    }

    public function hasEndedBy(\DateTimeImmutable $now): bool
    {
        return $this->end <= $now;
    }

    /**
     * Nombre de minutes entre "maintenant" et le debut du creneau
     * (negatif si le creneau a deja commence).
     */
    public function minutesUntilStart(\DateTimeImmutable $now): int
    {
        return intdiv($this->start->getTimestamp() - $now->getTimestamp(), 60);
    }

    public function equals(self $other): bool
    {
        return $this->start->getTimestamp() === $other->start->getTimestamp()
            && $this->end->getTimestamp() === $other->end->getTimestamp();
    }
}
