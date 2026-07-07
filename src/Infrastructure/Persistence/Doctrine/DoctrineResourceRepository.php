<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine;

use App\Domain\Booking\Entity\Resource;
use App\Domain\Booking\Port\Out\ResourceRepository;
use App\Domain\Booking\ValueObject\ResourceId;
use App\Infrastructure\Persistence\Doctrine\Entity\ResourceRecord;
use Doctrine\ORM\EntityManagerInterface;

final class DoctrineResourceRepository implements ResourceRepository
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function ofId(ResourceId $id): ?Resource
    {
        $record = $this->em->find(ResourceRecord::class, $id->toString());

        return $record instanceof ResourceRecord ? $this->toDomain($record) : null;
    }

    public function all(): array
    {
        $records = $this->em->getRepository(ResourceRecord::class)->findBy([], ['name' => 'ASC']);

        return array_map(fn (ResourceRecord $r): Resource => $this->toDomain($r), $records);
    }

    private function toDomain(ResourceRecord $record): Resource
    {
        return Resource::create(
            ResourceId::fromString($record->id),
            $record->name,
            $record->capacity,
        );
    }
}
