<?php

declare(strict_types=1);

namespace App\UI\Http\Controller;

use App\Domain\Booking\Port\Out\BookingRepository;
use App\Domain\Booking\Port\Out\ResourceRepository;
use App\Domain\Booking\ValueObject\ResourceId;
use App\Domain\Booking\ValueObject\TimeSlot;
use App\UI\Http\BookingPresenter;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Adapter entrant HTTP - lecture des ressources et de leur planning.
 * Cote LECTURE, on interroge directement les ports de repository (CQRS-lite),
 * comme dans la version Laravel.
 */
#[AsController]
final class ResourceController
{
    public function __construct(
        private readonly ResourceRepository $resources,
        private readonly BookingRepository $bookings,
    ) {
    }

    #[Route('/api/resources', methods: ['GET'])]
    public function index(): JsonResponse
    {
        return new JsonResponse([
            'data' => array_map(BookingPresenter::resource(...), $this->resources->all()),
        ]);
    }

    #[Route('/api/resources/{resourceId}/schedule', methods: ['GET'])]
    public function schedule(Request $request, string $resourceId): JsonResponse
    {
        $from = $request->query->getString('from');
        $to = $request->query->getString('to');

        if ($from === '' || $to === '') {
            return new JsonResponse(['error' => 'ValidationError', 'message' => 'Parametres from/to requis.'], 422);
        }

        $window = TimeSlot::create(new \DateTimeImmutable($from), new \DateTimeImmutable($to));
        $bookings = $this->bookings->overlapping(ResourceId::fromString($resourceId), $window);

        return new JsonResponse(['data' => array_map(BookingPresenter::booking(...), $bookings)]);
    }
}
