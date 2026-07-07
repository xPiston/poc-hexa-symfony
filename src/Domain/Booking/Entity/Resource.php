<?php

declare(strict_types=1);

namespace App\Domain\Booking\Entity;

use App\Domain\Booking\ValueObject\ResourceId;

/**
 * Ressource reservable (salle, praticien, materiel...). Entite de reference.
 *
 * `capacity` = nombre de reservations confirmees pouvant coexister sur des
 * creneaux qui se chevauchent. Une salle de reunion classique a une capacite
 * de 1 ; un court de tennis partageable, une piscine, etc. peuvent avoir N.
 * Ce parametre garde le domaine GENERIQUE (l'un des objectifs du POC).
 *
 * Aucune logique de persistance ici : pas d'Active Record, pas d'extends Model.
 * L'entite ne sait pas qu'elle sera un jour stockee.
 */
final class Resource
{
    private function __construct(
        private readonly ResourceId $id,
        private readonly string $name,
        private readonly int $capacity,
    ) {
    }

    public static function create(ResourceId $id, string $name, int $capacity = 1): self
    {
        if (trim($name) === '') {
            throw new \InvalidArgumentException('Le nom de la ressource ne peut pas etre vide.');
        }
        if ($capacity < 1) {
            throw new \InvalidArgumentException('La capacite d\'une ressource doit etre >= 1.');
        }

        return new self($id, $name, $capacity);
    }

    public function id(): ResourceId
    {
        return $this->id;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function capacity(): int
    {
        return $this->capacity;
    }
}
