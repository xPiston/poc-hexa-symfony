<?php

declare(strict_types=1);

use App\Application\Booking\Exception\ResourceNotFoundException;
use App\Domain\Booking\Exception\BookingInThePastException;
use App\Domain\Booking\Exception\OverlappingBookingException;
use App\Domain\Booking\Port\In\Command\CreateBookingCommand;
use App\Domain\Booking\ValueObject\AttendeeId;
use App\Domain\Booking\ValueObject\BookingStatus;

it('cree une reservation en attente quand le creneau est disponible', function () {
    $scenario = scenario('2026-07-03 09:00');
    $resourceId = $scenario->withResource();

    $result = $scenario->create->handle(new CreateBookingCommand(
        resourceId: $resourceId->toString(),
        attendeeId: AttendeeId::generate()->toString(),
        startsAt: '2026-07-05 10:00',
        endsAt: '2026-07-05 11:00',
    ));

    expect($result->status)->toBe(BookingStatus::Pending->value)
        ->and($result->waitlisted)->toBeFalse()
        ->and($scenario->bookings->ofId(
            App\Domain\Booking\ValueObject\BookingId::fromString($result->bookingId),
        ))->not->toBeNull();
});

it('refuse un creneau dans le passe avec une exception metier dediee', function () {
    $scenario = scenario('2026-07-03 09:00');
    $resourceId = $scenario->withResource();

    $scenario->create->handle(new CreateBookingCommand(
        resourceId: $resourceId->toString(),
        attendeeId: AttendeeId::generate()->toString(),
        startsAt: '2026-07-01 10:00',
        endsAt: '2026-07-01 11:00',
    ));
})->throws(BookingInThePastException::class);

it('leve OverlappingBookingException quand la ressource est complete sans liste d attente', function () {
    $scenario = scenario('2026-07-03 09:00');
    $resourceId = $scenario->withResource(capacity: 1);

    // 1ere reservation confirmee occupe la capacite.
    $first = $scenario->create->handle(new CreateBookingCommand(
        $resourceId->toString(),
        AttendeeId::generate()->toString(),
        '2026-07-05 10:00',
        '2026-07-05 11:00',
    ));
    $scenario->confirm->handle(new App\Domain\Booking\Port\In\Command\ConfirmBookingCommand($first->bookingId));

    // 2eme sur un creneau chevauchant, sans opt-in liste d'attente.
    $scenario->create->handle(new CreateBookingCommand(
        $resourceId->toString(),
        AttendeeId::generate()->toString(),
        '2026-07-05 10:30',
        '2026-07-05 11:30',
    ));
})->throws(OverlappingBookingException::class);

it('inscrit en liste d attente quand la ressource est complete et que l opt-in est demande', function () {
    $scenario = scenario('2026-07-03 09:00');
    $resourceId = $scenario->withResource(capacity: 1);

    $first = $scenario->create->handle(new CreateBookingCommand(
        $resourceId->toString(),
        AttendeeId::generate()->toString(),
        '2026-07-05 10:00',
        '2026-07-05 11:00',
    ));
    $scenario->confirm->handle(new App\Domain\Booking\Port\In\Command\ConfirmBookingCommand($first->bookingId));

    $second = $scenario->create->handle(new CreateBookingCommand(
        resourceId: $resourceId->toString(),
        attendeeId: AttendeeId::generate()->toString(),
        startsAt: '2026-07-05 10:30',
        endsAt: '2026-07-05 11:30',
        joinWaitlistIfFull: true,
    ));

    expect($second->waitlisted)->toBeTrue()
        ->and($second->status)->toBe(BookingStatus::Pending->value);
});

it('leve ResourceNotFoundException pour une ressource inconnue', function () {
    $scenario = scenario('2026-07-03 09:00');

    $scenario->create->handle(new CreateBookingCommand(
        resourceId: App\Domain\Booking\ValueObject\ResourceId::generate()->toString(),
        attendeeId: AttendeeId::generate()->toString(),
        startsAt: '2026-07-05 10:00',
        endsAt: '2026-07-05 11:00',
    ));
})->throws(ResourceNotFoundException::class);
