<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Configuration Pest (version Symfony)
|--------------------------------------------------------------------------
|
| Les tests d'APPLICATION cablent les use cases avec des adapters en memoire
| (Tests\Support\BookingScenario) et ne bootent AUCUN framework : le meme
| harnais que dans la version Laravel, preuve que la couche Application est
| independante de l'infrastructure ET du framework.
|
| Les suites Integration/Feature (qui, elles, bootent le kernel Symfony) seront
| rattachees a KernelTestCase / WebTestCase aux etapes suivantes.
|
*/

use App\Domain\Booking\Port\Out\BookingRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Tests\Support\BookingScenario;

function scenario(string $now = '2026-07-03 09:00'): BookingScenario
{
    return new BookingScenario($now);
}

function resetSchema(EntityManagerInterface $em): void
{
    $tool = new SchemaTool($em);
    $metadata = $em->getMetadataFactory()->getAllMetadata();
    $tool->dropSchema($metadata);
    $tool->createSchema($metadata);
}

/*
| Les suites Integration/Feature bootent le kernel Symfony (KernelTestCase).
| Avant chaque test d'integration, on recree un schema SQLite neuf (equivalent
| du RefreshDatabase de la version Laravel) et on expose l'EM + le port
| repository via $this pour les tests.
*/
uses(KernelTestCase::class)
    ->beforeEach(function (): void {
        static::bootKernel();
        $container = static::getContainer();
        $this->em = $container->get(EntityManagerInterface::class);
        $this->bookings = $container->get(BookingRepository::class);

        resetSchema($this->em);
    })
    ->in('Integration');

// Les tests Feature bootent un client HTTP (WebTestCase) + un schema neuf.
uses(WebTestCase::class)
    ->beforeEach(function (): void {
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        resetSchema($this->em);
    })
    ->in('Feature');
