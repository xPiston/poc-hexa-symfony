<?php

declare(strict_types=1);

namespace App\Domain\Shared\Exception;

/**
 * Racine de toutes les exceptions METIER du domaine.
 *
 * On etend \RuntimeException (et non \Exception) car une violation de regle
 * metier est une condition d'execution, pas une erreur de programmation.
 *
 * Pourquoi une exception plutot qu'un code retour / un booleen ?
 *  - Une regle metier violee est un evenement EXCEPTIONNEL au sens propre :
 *    on ne veut pas que l'appelant puisse "oublier" de tester un booleen.
 *  - Le type de l'exception porte l'intention metier (OverlappingBooking,
 *    InvalidTransition...), ce qui rend le code appelant explicite et permet
 *    aux adapters (HTTP, CLI) de mapper chaque cas sur une reponse dediee
 *    (409, 422, ...) sans if/else sur des chaines de caracteres.
 */
abstract class DomainException extends \RuntimeException
{
}
