<?php

declare(strict_types=1);

namespace App\UI\Http\Controller;

use App\Infrastructure\Persistence\Doctrine\Entity\ApiToken;
use App\Infrastructure\Persistence\Doctrine\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/**
 * Adapter entrant d'AUTHENTIFICATION (jetons Bearer). Hors coeur metier :
 * le domaine ne connait que des AttendeeId opaques.
 */
#[AsController]
final class AuthController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserPasswordHasherInterface $hasher,
    ) {
    }

    #[Route('/api/login', methods: ['POST'])]
    public function login(Request $request): JsonResponse
    {
        /** @var array{email?: string, password?: string} $data */
        $data = json_decode($request->getContent() ?: '{}', true) ?? [];
        $user = $this->em->getRepository(User::class)->findOneBy(['email' => $data['email'] ?? '']);

        if (! $user instanceof User || ! $this->hasher->isPasswordValid($user, $data['password'] ?? '')) {
            return new JsonResponse(['error' => 'InvalidCredentials', 'message' => 'Identifiants invalides.'], 422);
        }

        $token = bin2hex(random_bytes(32));
        $this->em->persist(new ApiToken($user, $token));
        $this->em->flush();

        return new JsonResponse(['token' => $token, 'user' => $this->payload($user)]);
    }

    #[Route('/api/me', methods: ['GET'])]
    public function me(#[CurrentUser] User $user): JsonResponse
    {
        return new JsonResponse(['user' => $this->payload($user)]);
    }

    #[Route('/api/logout', methods: ['POST'])]
    public function logout(Request $request): JsonResponse
    {
        $authorization = $request->headers->get('Authorization', '');
        if (str_starts_with($authorization, 'Bearer ')) {
            $token = $this->em->find(ApiToken::class, substr($authorization, 7));
            if ($token instanceof ApiToken) {
                $this->em->remove($token);
                $this->em->flush();
            }
        }

        return new JsonResponse(null, 204);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'attendee_id' => $user->attendeeId,
        ];
    }
}
