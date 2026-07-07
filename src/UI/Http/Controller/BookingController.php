<?php

declare(strict_types=1);

namespace App\UI\Http\Controller;

use App\Domain\Booking\Port\In\CancelBooking;
use App\Domain\Booking\Port\In\Command\CancelBookingCommand;
use App\Domain\Booking\Port\In\Command\ConfirmBookingCommand;
use App\Domain\Booking\Port\In\Command\CreateBookingCommand;
use App\Domain\Booking\Port\In\ConfirmBooking;
use App\Domain\Booking\Port\In\CreateBooking;
use App\Domain\Booking\Port\Out\BookingRepository;
use App\Domain\Booking\ValueObject\AttendeeId;
use App\Domain\Booking\ValueObject\BookingId;
use App\Infrastructure\Persistence\Doctrine\Entity\User;
use App\UI\Http\BookingPresenter;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/**
 * Adapter entrant HTTP du contexte Reservation.
 *
 * ECRITURES via les PORTS ENTRANTS (interfaces de use case) ; LECTURES via le
 * port BookingRepository (CQRS-lite). Les exceptions metier remontent et sont
 * traduites en HTTP par DomainExceptionListener. Le meme use case CreateBooking
 * est aussi expose en CLI : un coeur, plusieurs adapters entrants.
 */
#[AsController]
final class BookingController
{
    public function __construct(
        private readonly CreateBooking $createBooking,
        private readonly ConfirmBooking $confirmBooking,
        private readonly CancelBooking $cancelBooking,
        private readonly BookingRepository $bookings,
    ) {
    }

    #[Route('/api/bookings', methods: ['GET'])]
    public function index(#[CurrentUser] User $user): JsonResponse
    {
        $bookings = $this->bookings->forAttendee(AttendeeId::fromString($user->attendeeId));

        return new JsonResponse(['data' => array_map(BookingPresenter::booking(...), $bookings)]);
    }

    #[Route('/api/bookings', methods: ['POST'])]
    public function store(Request $request, #[CurrentUser] User $user): JsonResponse
    {
        /** @var array<string, mixed> $body */
        $body = json_decode($request->getContent() ?: '{}', true) ?? [];

        if ($error = $this->validate($body)) {
            return $error;
        }

        $result = $this->createBooking->handle(new CreateBookingCommand(
            resourceId: (string) $body['resource_id'],
            attendeeId: $user->attendeeId,
            startsAt: (string) $body['starts_at'],
            endsAt: (string) $body['ends_at'],
            joinWaitlistIfFull: (bool) ($body['join_waitlist'] ?? false),
        ));

        return $this->bookingResponse($result->bookingId, 201);
    }

    #[Route('/api/bookings/{id}/confirm', methods: ['POST'])]
    public function confirm(string $id): JsonResponse
    {
        $result = $this->confirmBooking->handle(new ConfirmBookingCommand($id));

        return $this->bookingResponse($result->bookingId, 200);
    }

    #[Route('/api/bookings/{id}/cancel', methods: ['POST'])]
    public function cancel(string $id): JsonResponse
    {
        $result = $this->cancelBooking->handle(new CancelBookingCommand($id));

        return new JsonResponse([
            'id' => $result->bookingId,
            'status' => $result->status,
            'penalty_applied' => $result->penaltyApplied,
            'promoted_booking_id' => $result->promotedBookingId,
        ]);
    }

    /**
     * Validation TECHNIQUE uniquement (presence, format, coherence). Les regles
     * METIER (passe, duree, disponibilite) restent dans le domaine.
     *
     * @param array<string, mixed> $body
     */
    private function validate(array $body): ?JsonResponse
    {
        $errors = [];

        $resourceId = (string) ($body['resource_id'] ?? '');
        if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $resourceId) !== 1) {
            $errors['resource_id'] = 'UUID de ressource requis.';
        }

        $start = $this->parseDate($body['starts_at'] ?? null);
        $end = $this->parseDate($body['ends_at'] ?? null);
        if ($start === null) {
            $errors['starts_at'] = 'Date de debut invalide.';
        }
        if ($end === null) {
            $errors['ends_at'] = 'Date de fin invalide.';
        }
        if ($start !== null && $end !== null && $end <= $start) {
            $errors['ends_at'] = 'La fin doit etre posterieure au debut.';
        }

        if ($errors !== []) {
            return new JsonResponse(['error' => 'ValidationError', 'violations' => $errors], 422);
        }

        return null;
    }

    private function parseDate(mixed $value): ?\DateTimeImmutable
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return new \DateTimeImmutable($value);
        } catch (\Exception) {
            return null;
        }
    }

    private function bookingResponse(string $bookingId, int $status): JsonResponse
    {
        $booking = $this->bookings->ofId(BookingId::fromString($bookingId));

        return new JsonResponse(['data' => BookingPresenter::booking($booking)], $status);
    }
}
