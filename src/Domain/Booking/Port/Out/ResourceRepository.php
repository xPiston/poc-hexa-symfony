<?php

declare(strict_types=1);

namespace App\Domain\Booking\Port\Out;

use App\Domain\Booking\Entity\Resource;
use App\Domain\Booking\ValueObject\ResourceId;

/**
 * Port sortant : acces aux ressources reservables.
 */
interface ResourceRepository
{
    public function ofId(ResourceId $id): ?Resource;

    /**
     * @return list<Resource>
     */
    public function all(): array;
}
