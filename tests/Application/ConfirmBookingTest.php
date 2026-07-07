<?php

declare(strict_types=1);

use App\Domain\Booking\Exception\OverlappingBookingException;
use App\Domain\Booking\Port\In\Command\ConfirmBookingCommand;
use App\Domain\Booking\Port\In\Command\CreateBookingCommand;
use App\Domain\Booking\ValueObject\AttendeeId;
use App\Domain\Booking\ValueObject\BookingStatus;

it('confirme une reservation en attente', function () {
    $scenario = scenario('2026-07-03 09:00');
    $resourceId = $scenario->withResource();

    $created = $scenario->create->handle(new CreateBookingCommand(
        $resourceId->toString(),
        AttendeeId::generate()->toString(),
        '2026-07-05 10:00',
        '2026-07-05 11:00',
    ));

    $confirmed = $scenario->confirm->handle(new ConfirmBookingCommand($created->bookingId));

    expect($confirmed->status)->toBe(BookingStatus::Confirmed->value);
});

it('empeche la confirmation quand un concurrent a confirme le meme creneau en premier', function () {
    $scenario = scenario('2026-07-03 09:00');
    $resourceId = $scenario->withResource(capacity: 1);

    // Deux "holds" EN_ATTENTE sur le meme creneau (autorise : un hold ne
    // consomme pas la capacite).
    $alice = $scenario->create->handle(new CreateBookingCommand(
        $resourceId->toString(),
        AttendeeId::generate()->toString(),
        '2026-07-05 10:00',
        '2026-07-05 11:00',
    ));
    $bob = $scenario->create->handle(new CreateBookingCommand(
        $resourceId->toString(),
        AttendeeId::generate()->toString(),
        '2026-07-05 10:00',
        '2026-07-05 11:00',
        joinWaitlistIfFull: true,
    ));

    // Alice confirme en premier -> OK.
    $scenario->confirm->handle(new ConfirmBookingCommand($alice->bookingId));

    // Bob tente de confirmer -> capacite deja prise.
    $scenario->confirm->handle(new ConfirmBookingCommand($bob->bookingId));
})->throws(OverlappingBookingException::class);
