<?php

declare(strict_types=1);

use App\Domain\Booking\Port\In\Command\ConfirmBookingCommand;
use App\Domain\Booking\Port\In\Command\CreateBookingCommand;
use App\Domain\Booking\ValueObject\AttendeeId;
use App\Domain\Booking\ValueObject\BookingId;
use App\Domain\Booking\ValueObject\BookingStatus;

it('expire les reservations en attente au-dela du delai et laisse les autres', function () {
    // Delai d'expiration par defaut : 15 min.
    $scenario = scenario('2026-07-03 09:00');
    $resourceId = $scenario->withResource();

    // Un hold cree a 09:00.
    $stale = $scenario->create->handle(new CreateBookingCommand(
        $resourceId->toString(),
        AttendeeId::generate()->toString(),
        '2026-07-05 10:00',
        '2026-07-05 11:00',
    ));

    // On avance l'horloge de 20 min -> le hold devient expirable.
    $scenario->clock->advance('PT20M');

    // Un second hold cree "maintenant" (09:20) ne doit PAS expirer.
    $fresh = $scenario->create->handle(new CreateBookingCommand(
        $resourceId->toString(),
        AttendeeId::generate()->toString(),
        '2026-07-06 10:00',
        '2026-07-06 11:00',
    ));

    $result = $scenario->expire->handle();

    expect($result->expiredCount)->toBe(1);

    $staleBooking = $scenario->bookings->ofId(BookingId::fromString($stale->bookingId));
    $freshBooking = $scenario->bookings->ofId(BookingId::fromString($fresh->bookingId));

    expect($staleBooking?->status())->toBe(BookingStatus::Expired)
        ->and($freshBooking?->status())->toBe(BookingStatus::Pending);
});

it('n expire pas une reservation confirmee', function () {
    $scenario = scenario('2026-07-03 09:00');
    $resourceId = $scenario->withResource();

    $created = $scenario->create->handle(new CreateBookingCommand(
        $resourceId->toString(),
        AttendeeId::generate()->toString(),
        '2026-07-05 10:00',
        '2026-07-05 11:00',
    ));
    $scenario->confirm->handle(new ConfirmBookingCommand($created->bookingId));

    $scenario->clock->advance('PT2H');
    $result = $scenario->expire->handle();

    expect($result->expiredCount)->toBe(0)
        ->and($scenario->bookings->ofId(BookingId::fromString($created->bookingId))?->status())
        ->toBe(BookingStatus::Confirmed);
});
