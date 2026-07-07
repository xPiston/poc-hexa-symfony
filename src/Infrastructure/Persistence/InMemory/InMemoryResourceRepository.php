<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\InMemory;

use App\Domain\Booking\Entity\Resource;
use App\Domain\Booking\Port\Out\ResourceRepository;
use App\Domain\Booking\ValueObject\ResourceId;

final class InMemoryResourceRepository implements ResourceRepository
{
    /** @var array<string, Resource> */
    private array $resources = [];

    public function add(Resource $resource): void
    {
        $this->resources[$resource->id()->toString()] = $resource;
    }

    public function ofId(ResourceId $id): ?Resource
    {
        return $this->resources[$id->toString()] ?? null;
    }

    public function all(): array
    {
        return array_values($this->resources);
    }
}
