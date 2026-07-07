# POC — Architecture hexagonale avec Symfony

Même projet que [la version Laravel](https://github.com/xPiston/poc-hexa-laravel), mais côté Symfony. L'intérêt de l'exercice : le
domaine et les use cases (`src/Domain` et `src/Application`) ont été repris tels quels depuis la
version Laravel, sans une ligne de changement. Seuls les adapters diffèrent — Doctrine à la place
d'Eloquent, contrôleurs et commandes Symfony, `config/services.yaml` pour brancher les ports sur
leurs implémentations, et Deptrac pour vérifier les règles de dépendance entre couches.

Autrement dit, le métier ne sait pas quel framework l'entoure : c'est le but de l'architecture
hexagonale, et le fait de le faire tourner à l'identique sous deux frameworks le montre bien.

Projet réalisé dans le cadre de ma recherche d'emploi. Contact : contact@dllv.fr

## Stack

Symfony 8.1, PHP 8.4, Doctrine, PostgreSQL, React + Vite + Tailwind, Pest / PHPUnit, Deptrac, Docker.

## Lancer

```bash
docker compose up --build
```

- API : http://localhost:8080
- Front : http://localhost:5174
- Mails (Mailpit) : http://localhost:8026

Comptes de démo (mot de passe `password`) : `alice@booking.test`, `bob@booking.test`,
`carol@booking.test`.

Les ports sont décalés par rapport à la version Laravel pour pouvoir lancer les deux en même temps
(ou cohabiter avec un Postgres/Mailpit local). Ils se règlent dans `docker-compose.yml`.

## Tests

```bash
composer test:domain        # domaine pur, sans booter Symfony
composer test:application   # use cases, adapters en mémoire
composer test:integration   # repository Doctrine sur SQLite
composer test:feature       # API HTTP
composer test:arch          # Deptrac : règles de dépendance
```

PHPStan niveau max sur le domaine et les use cases : `vendor/bin/phpstan analyse`.

## Organisation

```
src/
  Domain/          métier pur (repris de la version Laravel)
  Application/     use cases (repris de la version Laravel)
  Infrastructure/  adapters sortants (Doctrine, mailer, horloge)
  UI/              adapters entrants (contrôleurs, commandes console)
```

Le seul fichier qui relie les ports (interfaces du domaine) à leurs implémentations est
`config/services.yaml` — l'équivalent du `DomainServiceProvider` côté Laravel.
