<?php

declare(strict_types=1);

namespace App\Domain\Booking\ValueObject;

use App\Domain\Shared\ValueObject\Identifier;

/**
 * Identifiant de la personne qui reserve (participant).
 * Le domaine ne connait PAS la notion d'"utilisateur Laravel" : il ne manipule
 * qu'un identifiant opaque. Le mapping vers un User applicatif est un detail
 * d'infrastructure.
 */
final class AttendeeId extends Identifier
{
}
