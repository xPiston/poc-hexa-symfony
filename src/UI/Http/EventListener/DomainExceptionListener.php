<?php

declare(strict_types=1);

namespace App\UI\Http\EventListener;

use App\Application\Booking\Exception\BookingNotFoundException;
use App\Application\Booking\Exception\ResourceNotFoundException;
use App\Domain\Booking\Exception\BookingInThePastException;
use App\Domain\Booking\Exception\BookingTooFarInAdvanceException;
use App\Domain\Booking\Exception\CannotCancelBookingException;
use App\Domain\Booking\Exception\InvalidBookingDurationException;
use App\Domain\Booking\Exception\InvalidBookingTransitionException;
use App\Domain\Booking\Exception\InvalidTimeSlotException;
use App\Domain\Booking\Exception\NotWaitlistedException;
use App\Domain\Booking\Exception\OverlappingBookingException;
use App\Domain\Shared\Exception\InvalidIdentifierException;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Traduit les exceptions METIER en reponses HTTP, en UN SEUL endroit.
 * Equivalent Symfony du ApiExceptionMap Laravel : le type de l'exception pilote
 * le code (409 conflit, 422 regle de validite, 404 introuvable).
 */
#[AsEventListener(event: KernelEvents::EXCEPTION)]
final class DomainExceptionListener
{
    /** @var array<class-string<\Throwable>, int> */
    private const STATUS = [
        OverlappingBookingException::class => 409,
        InvalidBookingTransitionException::class => 409,
        CannotCancelBookingException::class => 409,
        NotWaitlistedException::class => 409,

        BookingInThePastException::class => 422,
        BookingTooFarInAdvanceException::class => 422,
        InvalidBookingDurationException::class => 422,
        InvalidTimeSlotException::class => 422,
        InvalidIdentifierException::class => 422,

        BookingNotFoundException::class => 404,
        ResourceNotFoundException::class => 404,
    ];

    public function __invoke(ExceptionEvent $event): void
    {
        if (! str_starts_with($event->getRequest()->getPathInfo(), '/api')) {
            return;
        }

        $exception = $event->getThrowable();
        $status = self::STATUS[$exception::class] ?? null;

        if ($status === null) {
            return; // laisse Symfony gerer (401, 404 routing, 500...)
        }

        $event->setResponse(new JsonResponse([
            'error' => (new \ReflectionClass($exception))->getShortName(),
            'message' => $exception->getMessage(),
        ], $status));
    }
}
