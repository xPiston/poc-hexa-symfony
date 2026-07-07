<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Application\Booking\CancelBooking\CancelBookingHandler;
use App\Application\Booking\ConfirmBooking\ConfirmBookingHandler;
use App\Application\Booking\CreateBooking\CreateBookingHandler;
use App\Application\Booking\ExpirePendingBookings\ExpirePendingBookingsHandler;
use App\Application\Booking\PromoteFromWaitlist\PromoteFromWaitlistHandler;
use App\Domain\Booking\Entity\Resource;
use App\Domain\Booking\Service\SlotAvailabilityChecker;
use App\Domain\Booking\Service\WaitlistPromotionService;
use App\Domain\Booking\ValueObject\BookingConstraints;
use App\Domain\Booking\ValueObject\CancellationPolicy;
use App\Domain\Booking\ValueObject\ResourceId;
use App\Infrastructure\Clock\FixedClock;
use App\Infrastructure\Notification\RecordingNotifier;
use App\Infrastructure\Persistence\InMemory\InMemoryBookingRepository;
use App\Infrastructure\Persistence\InMemory\InMemoryResourceRepository;

/**
 * Cable une "hexagone" complet avec des adapters EN MEMOIRE.
 *
 * C'est exactement ce que fera DomainServiceProvider cote Laravel, mais a la
 * main et sans framework : la meme couche Application fonctionne a l'identique,
 * ce qui demontre son independance vis-a-vis de l'infrastructure.
 */
final class BookingScenario
{
    public InMemoryBookingRepository $bookings;
    public InMemoryResourceRepository $resources;
    public FixedClock $clock;
    public RecordingNotifier $notifier;
    public BookingConstraints $constraints;
    public CancellationPolicy $policy;

    public CreateBookingHandler $create;
    public ConfirmBookingHandler $confirm;
    public CancelBookingHandler $cancel;
    public PromoteFromWaitlistHandler $promote;
    public ExpirePendingBookingsHandler $expire;

    public function __construct(string $now = '2026-07-03 09:00')
    {
        $this->bookings = new InMemoryBookingRepository();
        $this->resources = new InMemoryResourceRepository();
        $this->clock = new FixedClock($now);
        $this->notifier = new RecordingNotifier();
        $this->constraints = BookingConstraints::default();
        $this->policy = CancellationPolicy::default();

        $availability = new SlotAvailabilityChecker();
        $promotionService = new WaitlistPromotionService($availability);

        $this->create = new CreateBookingHandler(
            $this->bookings,
            $this->resources,
            $availability,
            $this->clock,
            $this->constraints,
        );
        $this->confirm = new ConfirmBookingHandler(
            $this->bookings,
            $this->resources,
            $availability,
        );
        $this->promote = new PromoteFromWaitlistHandler(
            $this->bookings,
            $this->resources,
            $promotionService,
            $this->notifier,
        );
        $this->cancel = new CancelBookingHandler(
            $this->bookings,
            $this->promote,
            $this->clock,
            $this->policy,
        );
        $this->expire = new ExpirePendingBookingsHandler(
            $this->bookings,
            $this->clock,
            $this->constraints,
        );
    }

    public function withResource(string $name = 'Salle Everest', int $capacity = 1): ResourceId
    {
        $id = ResourceId::generate();
        $this->resources->add(Resource::create($id, $name, $capacity));

        return $id;
    }
}
