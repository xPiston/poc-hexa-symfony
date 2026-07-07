<?php

declare(strict_types=1);

namespace App\Domain\Shared\ValueObject;

use App\Domain\Shared\Exception\InvalidIdentifierException;

/**
 * Base immuable pour tous les identifiants typES du domaine.
 *
 * POURQUOI un Value Object plutot qu'un simple `string` ?
 *  - Type-safety : une methode qui attend un BookingId ne peut PAS recevoir
 *    un ResourceId par erreur, meme si les deux sont des UUID. Le compilateur
 *    (et PHPStan) attrape la faute avant l'execution.
 *  - Validation centralisee : un identifiant invalide ne peut jamais exister
 *    en memoire (fail-fast a la construction).
 *  - Intention : `Booking::request(BookingId $id, ...)` se lit tout seul.
 *
 * La generation d'UUID v4 est faite ICI, en PHP natif (random_bytes), pour
 * garder le domaine litteralement SANS aucune dependance tierce.
 */
abstract class Identifier
{
    final private function __construct(private readonly string $value)
    {
    }

    public static function fromString(string $value): static
    {
        $value = trim($value);

        if (! self::isValidUuid($value)) {
            throw InvalidIdentifierException::forValue(static::class, $value);
        }

        return new static($value);
    }

    public static function generate(): static
    {
        return new static(self::uuidV4());
    }

    public function toString(): string
    {
        return $this->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }

    /**
     * Egalite STRUCTURELLE : meme type concret ET meme valeur.
     * Deux Value Objects sont interchangeables s'ils sont egaux.
     */
    public function equals(self $other): bool
    {
        return static::class === $other::class && $this->value === $other->value;
    }

    private static function isValidUuid(string $value): bool
    {
        return $value !== '' && preg_match(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',
            $value,
        ) === 1;
    }

    private static function uuidV4(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40); // version 4
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80); // variant RFC 4122

        /** @var string[] $chunks */
        $chunks = str_split(bin2hex($bytes), 4);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', $chunks);
    }
}
