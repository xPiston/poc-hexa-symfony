<?php

declare(strict_types=1);

namespace App\Application\Booking\Exception;

use App\Domain\Booking\ValueObject\ResourceId;

final class ResourceNotFoundException extends \RuntimeException
{
    public static function withId(ResourceId $id): self
    {
        return new self(sprintf('Ressource introuvable : %s.', $id->toString()));
    }
}
