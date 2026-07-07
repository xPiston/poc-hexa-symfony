<?php

declare(strict_types=1);

namespace App\Domain\Shared\Exception;

final class InvalidIdentifierException extends DomainException
{
    public static function forValue(string $type, string $value): self
    {
        $short = substr(strrchr($type, '\\') ?: $type, 1);

        return new self(sprintf(
            'La valeur "%s" n\'est pas un identifiant %s valide (UUID v4 attendu).',
            $value,
            $short !== '' ? $short : $type,
        ));
    }
}
