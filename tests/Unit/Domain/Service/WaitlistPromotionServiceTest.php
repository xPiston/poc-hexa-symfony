<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Service;

use App\Domain\Booking\Entity\Booking;
use App\Domain\Booking\Entity\Resource;
use App\Domain\Booking\Service\SlotAvailabilityChecker;
use App\Domain\Booking\Service\WaitlistPromotionService;
use App\Domain\Booking\ValueObject\AttendeeId;
use App\Domain\Booking\ValueObject\BookingId;
use App\Domain\Booking\ValueObject\BookingStatus;
use App\Domain\Booking\ValueObject\ResourceId;
use App\Domain\Booking\ValueObject\TimeSlot;
use PHPUnit\Framework\TestCase;

final class WaitlistPromotionServiceTest extends TestCase
{
    private WaitlistPromotionService $service;
    private ResourceId $resourceId;
    private Resource $resource;
    private TimeSlot $slot;

    protected function setUp(): void
    {
        $this->service = new WaitlistPromotionService(new SlotAvailabilityChecker());
        $this->resourceId = ResourceId::generate();
        $this->resource = Resource::create($this->resourceId, 'Salle', 1);
        $this->slot = TimeSlot::create(
            new \DateTimeImmutable('2026-07-10 10:00'),
            new \DateTimeImmutable('2026-07-10 11:00'),
        );
    }

    private function waitlisted(string $requestedAt, ?TimeSlot $slot = null): Booking
    {
        return Booking::request(
            BookingId::generate(),
            $this->resourceId,
            AttendeeId::generate(),
            $slot ?? $this->slot,
            new \DateTimeImmutable($requestedAt),
            waitlisted: true,
        );
    }

    public function test_it_promotes_the_earliest_waitlisted_candidate(): void
    {
        $later = $this->waitlisted('2026-07-02 09:00');
        $earlier = $this->waitlisted('2026-07-01 09:00');

        $promoted = $this->service->promoteNext(
            $this->resource,
            $this->slot,
            confirmedBookings: [],
            waitlistedBookings: [$later, $earlier],
        );

        self::assertSame($earlier, $promoted);
        self::assertSame(BookingStatus::Confirmed, $earlier->status());
        self::assertSame(BookingStatus::Pending, $later->status());
    }

    public function test_it_returns_null_when_no_candidate_overlaps_the_freed_slot(): void
    {
        $elsewhere = $this->waitlisted(
            '2026-07-01 09:00',
            TimeSlot::create(new \DateTimeImmutable('2026-07-10 14:00'), new \DateTimeImmutable('2026-07-10 15:00')),
        );

        $promoted = $this->service->promoteNext($this->resource, $this->slot, [], [$elsewhere]);

        self::assertNull($promoted);
        self::assertSame(BookingStatus::Pending, $elsewhere->status());
    }

    public function test_it_does_not_promote_when_capacity_is_still_full(): void
    {
        // Une reservation confirmee occupe deja la capacite de 1 -> pas de promotion.
        $stillConfirmed = Booking::request(
            BookingId::generate(),
            $this->resourceId,
            AttendeeId::generate(),
            $this->slot,
            new \DateTimeImmutable('2026-07-01 08:00'),
        );
        $stillConfirmed->confirm();

        $candidate = $this->waitlisted('2026-07-01 09:00');

        $promoted = $this->service->promoteNext(
            $this->resource,
            $this->slot,
            confirmedBookings: [$stillConfirmed],
            waitlistedBookings: [$candidate],
        );

        self::assertNull($promoted);
        self::assertSame(BookingStatus::Pending, $candidate->status());
    }
}
