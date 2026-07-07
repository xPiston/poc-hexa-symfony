<?php

declare(strict_types=1);

namespace App\Domain\Booking\Port\Out;

/**
 * Port sortant : source de temps.
 *
 * On n'appelle JAMAIS `new DateTimeImmutable()` ni `now()` dans le domaine ou
 * les use cases. Le temps est une DEPENDANCE injectee, ce qui rend toute la
 * logique temporelle (expiration, penalite d'annulation, passe/futur) 100%
 * deterministe et testable via une horloge figee (FrozenClock).
 *
 * Deux implementations prevues : SystemClock (prod) et FrozenClock (tests) ->
 * demonstration de l'interchangeabilite d'un port.
 */
interface Clock
{
    public function now(): \DateTimeImmutable;
}
