<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

use App\Infrastructure\Persistence\Doctrine\Entity\ApiToken;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Http\AccessToken\AccessTokenHandlerInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;

/**
 * Traduit un jeton Bearer en identite utilisateur pour le firewall "access_token".
 * Adapter de securite (infrastructure) : le domaine n'en sait rien.
 */
final class ApiTokenHandler implements AccessTokenHandlerInterface
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function getUserBadgeFrom(string $accessToken): UserBadge
    {
        $token = $this->em->find(ApiToken::class, $accessToken);

        if (! $token instanceof ApiToken) {
            throw new BadCredentialsException('Jeton invalide.');
        }

        return new UserBadge($token->user->getUserIdentifier());
    }
}
