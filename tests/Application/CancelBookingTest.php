<?php

declare(strict_types=1);

use App\Domain\Booking\Exception\CannotCancelBookingException;
use App\Domain\Booking\Port\In\Command\CancelBookingCommand;
use App\Domain\Booking\Port\In\Command\ConfirmBookingCommand;
use App\Domain\Booking\Port\In\Command\CreateBookingCommand;
use App\Domain\Booking\ValueObject\AttendeeId;
use App\Domain\Booking\ValueObject\BookingStatus;

/**
 * @return array{0: Tests\Support\BookingScenario, 1: string} scenario + bookingId confirme
 */
function aConfirmedBooking(string $now, string $start = '2026-07-05 10:00', string $end = '2026-07-05 11:00'): array
{
    $scenario = scenario($now);
    $resourceId = $scenario->withResource(capacity: 1);

    $created = $scenario->create->handle(new CreateBookingCommand(
        $resourceId->toString(),
        AttendeeId::generate()->toString(),
        $start,
        $end,
    ));
    $scenario->confirm->handle(new ConfirmBookingCommand($created->bookingId));

    return [$scenario, $created->bookingId];
}

it('annule sans penalite a plus de 24h du creneau', function () {
    // now = 2 jours avant le creneau -> annulation libre.
    [$scenario, $bookingId] = aConfirmedBooking('2026-07-03 09:00');

    $result = $scenario->cancel->handle(new CancelBookingCommand($bookingId));

    expect($result->status)->toBe(BookingStatus::Cancelled->value)
        ->and($result->penaltyApplied)->toBeFalse();
});

it('annule avec penalite a moins de 24h du creneau', function () {
    // now = quelques heures avant le creneau -> penalite.
    [$scenario, $bookingId] = aConfirmedBooking('2026-07-05 08:00');

    $result = $scenario->cancel->handle(new CancelBookingCommand($bookingId));

    expect($result->status)->toBe(BookingStatus::CancelledWithPenalty->value)
        ->and($result->penaltyApplied)->toBeTrue();
});

it('interdit d annuler une reservation dont le creneau est passe', function () {
    // On reserve et confirme AVANT le creneau...
    [$scenario, $bookingId] = aConfirmedBooking('2026-07-03 09:00');

    // ...puis le temps passe : on est maintenant apres la fin du creneau.
    $scenario->clock->setTo('2026-07-05 12:00');

    $scenario->cancel->handle(new CancelBookingCommand($bookingId));
})->throws(CannotCancelBookingException::class);

it('promeut automatiquement le premier en liste d attente et le notifie', function () {
    $scenario = scenario('2026-07-03 09:00');
    $resourceId = $scenario->withResource(capacity: 1);

    // Alice reserve et confirme.
    $alice = $scenario->create->handle(new CreateBookingCommand(
        $resourceId->toString(),
        AttendeeId::generate()->toString(),
        '2026-07-05 10:00',
        '2026-07-05 11:00',
    ));
    $scenario->confirm->handle(new ConfirmBookingCommand($alice->bookingId));

    // Bob s inscrit en liste d attente sur un creneau chevauchant.
    $bob = $scenario->create->handle(new CreateBookingCommand(
        resourceId: $resourceId->toString(),
        attendeeId: AttendeeId::generate()->toString(),
        startsAt: '2026-07-05 10:00',
        endsAt: '2026-07-05 11:00',
        joinWaitlistIfFull: true,
    ));
    expect($bob->waitlisted)->toBeTrue();

    // Alice annule -> Bob doit etre promu et notifie.
    $result = $scenario->cancel->handle(new CancelBookingCommand($alice->bookingId));

    expect($result->promotedBookingId)->toBe($bob->bookingId)
        ->and($scenario->notifier->promotions())->toContain($bob->bookingId);

    $promotedBooking = $scenario->bookings->ofId(
        App\Domain\Booking\ValueObject\BookingId::fromString($bob->bookingId),
    );
    expect($promotedBooking?->status())->toBe(BookingStatus::Confirmed);
});
