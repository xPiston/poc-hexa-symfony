<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Entity;

use App\Domain\Booking\Entity\Resource;
use App\Domain\Booking\ValueObject\ResourceId;
use PHPUnit\Framework\TestCase;

final class ResourceTest extends TestCase
{
    public function test_it_creates_a_resource_with_default_capacity_of_one(): void
    {
        $resource = Resource::create(ResourceId::generate(), 'Salle Everest');

        self::assertSame('Salle Everest', $resource->name());
        self::assertSame(1, $resource->capacity());
    }

    public function test_it_rejects_an_empty_name(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Resource::create(ResourceId::generate(), '   ');
    }

    public function test_it_rejects_a_capacity_below_one(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Resource::create(ResourceId::generate(), 'Salle', 0);
    }
}
