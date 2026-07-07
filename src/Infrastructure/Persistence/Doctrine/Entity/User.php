<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Utilisateur applicatif (concern SECURITE, couche infrastructure).
 *
 * Il porte un `attendeeId` UUID stable, expose au domaine comme AttendeeId :
 * le coeur metier ne connait jamais un "utilisateur Symfony", seulement un
 * identifiant opaque. Decouple de la notion de securite du framework.
 */
#[ORM\Entity]
#[ORM\Table(name: 'users')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\Column(type: 'string', length: 36)]
    public string $id;

    #[ORM\Column(name: 'attendee_id', type: 'string', length: 36, unique: true)]
    public string $attendeeId;

    #[ORM\Column(length: 180, unique: true)]
    public string $email;

    #[ORM\Column(length: 255)]
    public string $name;

    #[ORM\Column(length: 255)]
    public string $password;

    /** @var list<string> */
    #[ORM\Column(type: 'json')]
    public array $roles = [];

    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    /**
     * @return list<string>
     */
    public function getRoles(): array
    {
        return array_values(array_unique([...$this->roles, 'ROLE_USER']));
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    #[\Deprecated]
    public function eraseCredentials(): void
    {
        // Aucun secret transitoire a effacer (Symfony 7.3+ n'appelle plus cette methode).
    }
}
