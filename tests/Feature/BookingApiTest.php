<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Doctrine\Entity\ApiToken;
use App\Infrastructure\Persistence\Doctrine\Entity\ResourceRecord;
use App\Infrastructure\Persistence\Doctrine\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Container\ContainerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Uid\Uuid;

/**
 * Tests de CONTRAT de l'API REST (adapter entrant HTTP), version Symfony.
 * Memes comportements que la version Laravel : auth par jeton, validation,
 * traduction des exceptions metier en codes HTTP, format de sortie.
 *
 * $this->client et $this->em sont fournis par le beforeEach de tests/Pest.php.
 */
function makeUser(ContainerInterface $container): array
{
    /** @var EntityManagerInterface $em */
    $em = $container->get(EntityManagerInterface::class);
    /** @var UserPasswordHasherInterface $hasher */
    $hasher = $container->get(UserPasswordHasherInterface::class);

    $user = new User();
    $user->id = Uuid::v4()->toRfc4122();
    $user->attendeeId = Uuid::v4()->toRfc4122();
    $user->email = Uuid::v4()->toRfc4122().'@booking.test';
    $user->name = 'Test User';
    $user->password = $hasher->hashPassword($user, 'password');
    $em->persist($user);

    $token = bin2hex(random_bytes(16));
    $em->persist(new ApiToken($user, $token));
    $em->flush();

    return [$user, $token];
}

function seedResource(EntityManagerInterface $em, int $capacity = 1): string
{
    $id = Uuid::v4()->toRfc4122();
    $record = new ResourceRecord();
    $record->id = $id;
    $record->name = 'Salle '.substr($id, 0, 6);
    $record->capacity = $capacity;
    $em->persist($record);
    $em->flush();

    return $id;
}

function futureSlot(int $inDays = 2, int $startHour = 10, int $durationHours = 1): array
{
    $start = (new DateTimeImmutable('today'))->modify("+{$inDays} days")->setTime($startHour, 0);

    return [
        'starts_at' => $start->format(DateTimeInterface::ATOM),
        'ends_at' => $start->modify("+{$durationHours} hours")->format(DateTimeInterface::ATOM),
    ];
}

function api(KernelBrowser $client, string $method, string $uri, ?array $data = null, ?string $token = null): array
{
    $server = ['CONTENT_TYPE' => 'application/json'];
    if ($token !== null) {
        $server['HTTP_AUTHORIZATION'] = 'Bearer '.$token;
    }

    $client->request($method, $uri, server: $server, content: $data !== null ? json_encode($data) : null);
    $response = $client->getResponse();

    return [$response->getStatusCode(), json_decode($response->getContent() ?: 'null', true)];
}

it('refuse la creation sans authentification', function () {
    [$status] = api($this->client, 'POST', '/api/bookings', []);
    expect($status)->toBe(401);
});

it('expose la liste des ressources (public)', function () {
    seedResource($this->em);
    [$status, $body] = api($this->client, 'GET', '/api/resources');

    expect($status)->toBe(200)
        ->and($body['data'])->toHaveCount(1)
        ->and($body['data'][0])->toHaveKeys(['id', 'name', 'capacity']);
});

it('emet un jeton via /api/login', function () {
    [$user] = makeUser(static::getContainer());
    [$status, $body] = api($this->client, 'POST', '/api/login', ['email' => $user->email, 'password' => 'password']);

    expect($status)->toBe(200)
        ->and($body)->toHaveKeys(['token', 'user'])
        ->and($body['user'])->toHaveKeys(['id', 'name', 'email', 'attendee_id']);
});

it('cree une reservation en attente (201)', function () {
    [, $token] = makeUser(static::getContainer());
    $resource = seedResource($this->em);

    [$status, $body] = api($this->client, 'POST', '/api/bookings', ['resource_id' => $resource, ...futureSlot()], $token);

    expect($status)->toBe(201)
        ->and($body['data']['status'])->toBe('EN_ATTENTE')
        ->and($body['data']['waitlisted'])->toBeFalse();
});

it('confirme une reservation existante', function () {
    [, $token] = makeUser(static::getContainer());
    $resource = seedResource($this->em);

    [, $created] = api($this->client, 'POST', '/api/bookings', ['resource_id' => $resource, ...futureSlot()], $token);
    [$status, $body] = api($this->client, 'POST', "/api/bookings/{$created['data']['id']}/confirm", null, $token);

    expect($status)->toBe(200)->and($body['data']['status'])->toBe('CONFIRMEE');
});

it('renvoie 409 quand la ressource est complete sans liste d\'attente', function () {
    [, $token] = makeUser(static::getContainer());
    $resource = seedResource($this->em, capacity: 1);
    $slot = futureSlot();

    [, $first] = api($this->client, 'POST', '/api/bookings', ['resource_id' => $resource, ...$slot], $token);
    api($this->client, 'POST', "/api/bookings/{$first['data']['id']}/confirm", null, $token);

    [$status, $body] = api($this->client, 'POST', '/api/bookings', ['resource_id' => $resource, ...$slot], $token);

    expect($status)->toBe(409)->and($body['error'])->toBe('OverlappingBookingException');
});

it('propose la liste d\'attente avec l\'opt-in', function () {
    [, $token] = makeUser(static::getContainer());
    $resource = seedResource($this->em, capacity: 1);
    $slot = futureSlot();

    [, $first] = api($this->client, 'POST', '/api/bookings', ['resource_id' => $resource, ...$slot], $token);
    api($this->client, 'POST', "/api/bookings/{$first['data']['id']}/confirm", null, $token);

    [$status, $body] = api($this->client, 'POST', '/api/bookings', ['resource_id' => $resource, 'join_waitlist' => true, ...$slot], $token);

    expect($status)->toBe(201)->and($body['data']['waitlisted'])->toBeTrue();
});

it('annule et promeut automatiquement la liste d\'attente', function () {
    [, $aliceToken] = makeUser(static::getContainer());
    [, $bobToken] = makeUser(static::getContainer());
    $resource = seedResource($this->em, capacity: 1);
    $slot = futureSlot();

    [, $alice] = api($this->client, 'POST', '/api/bookings', ['resource_id' => $resource, ...$slot], $aliceToken);
    api($this->client, 'POST', "/api/bookings/{$alice['data']['id']}/confirm", null, $aliceToken);

    [, $bob] = api($this->client, 'POST', '/api/bookings', ['resource_id' => $resource, 'join_waitlist' => true, ...$slot], $bobToken);

    [$status, $body] = api($this->client, 'POST', "/api/bookings/{$alice['data']['id']}/cancel", null, $aliceToken);

    expect($status)->toBe(200)
        ->and($body['status'])->toBe('ANNULEE')
        ->and($body['penalty_applied'])->toBeFalse()
        ->and($body['promoted_booking_id'])->toBe($bob['data']['id']);
});

it('valide techniquement la requete (422)', function () {
    [, $token] = makeUser(static::getContainer());

    [$status, $body] = api($this->client, 'POST', '/api/bookings', [], $token);

    expect($status)->toBe(422)->and($body['error'])->toBe('ValidationError');
});

it('traduit une regle metier violee en 422 (creneau dans le passe)', function () {
    [, $token] = makeUser(static::getContainer());
    $resource = seedResource($this->em);
    $start = (new DateTimeImmutable('today'))->modify('-1 day')->setTime(10, 0);

    [$status, $body] = api($this->client, 'POST', '/api/bookings', [
        'resource_id' => $resource,
        'starts_at' => $start->format(DateTimeInterface::ATOM),
        'ends_at' => $start->modify('+1 hour')->format(DateTimeInterface::ATOM),
    ], $token);

    expect($status)->toBe(422)->and($body['error'])->toBe('BookingInThePastException');
});

it('liste les reservations du participant authentifie', function () {
    [, $token] = makeUser(static::getContainer());
    $resource = seedResource($this->em);
    api($this->client, 'POST', '/api/bookings', ['resource_id' => $resource, ...futureSlot()], $token);

    [$status, $body] = api($this->client, 'GET', '/api/bookings', null, $token);

    expect($status)->toBe(200)->and($body['data'])->toHaveCount(1);
});
