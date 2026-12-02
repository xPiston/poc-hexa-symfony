<div align="center">

# POC — Architecture hexagonale avec Symfony

*Le domaine d'une application de réservation, repris tel quel depuis la version Laravel*

![Symfony](https://img.shields.io/badge/Symfony-8.1-000000?style=flat-square&logo=symfony&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.4-777bb4?style=flat-square&logo=php&logoColor=white)
![PostgreSQL](https://img.shields.io/badge/PostgreSQL-4169e1?style=flat-square&logo=postgresql&logoColor=white)
![React](https://img.shields.io/badge/React-18-61dafb?style=flat-square&logo=react&logoColor=black)
![Deptrac](https://img.shields.io/badge/Deptrac-règles%20vérifiées-6f42c1?style=flat-square)

[Pourquoi ce POC](#pourquoi-ce-poc) • [Stack](#stack) • [Lancer la démo](#lancer-la-démo) • [Tests](#tests) • [Organisation](#organisation)

</div>

Même projet que [la version Laravel](https://github.com/xPiston/poc-hexa-laravel), mais côté
Symfony. L'intérêt de l'exercice : le domaine et les use cases (`src/Domain` et `src/Application`)
ont été repris tels quels depuis la version Laravel, sans une ligne de changement. Seuls les
adapters diffèrent — Doctrine à la place d'Eloquent, contrôleurs et commandes Symfony,
`config/services.yaml` pour brancher les ports sur leurs implémentations, et Deptrac pour vérifier
les règles de dépendance entre couches.

Le domaine couvre une réservation de salles réaliste : machine à états de la réservation,
disponibilité par capacité, liste d'attente avec promotion automatique, pénalité d'annulation
tardive, et expiration des demandes non confirmées.

> [!NOTE]
> Projet réalisé dans le cadre de ma recherche d'emploi. Contact : contact@dllv.fr

## Pourquoi ce POC

**Le métier ne sait pas quel framework l'entoure.** C'est le but de l'architecture hexagonale, et le
fait de le faire tourner à l'identique sous deux frameworks le montre bien : `src/Domain` et
`src/Application` ont été copiés depuis la version Laravel sans modification. Ils ne connaissent ni
Symfony, ni Doctrine, ni HTTP.

**Le branchement tient dans un seul fichier.** Le domaine déclare des interfaces — repositories,
horloge, notification ; l'infrastructure les implémente, et `config/services.yaml` est le seul
endroit qui sait laquelle va avec laquelle. Changer d'ORM ou de canal de notification se fait là, et
nulle part ailleurs.

**La règle de dépendance est vérifiée, pas commentée.** `composer test:arch` échoue si une couche
importe une couche qu'elle n'a pas le droit de connaître. Sans ça, la pureté du cœur serait une
intention écrite en commentaire, qu'un `use` distrait suffirait à perdre.

> [!TIP]
> Le test qui résume le POC : les commandes console et les contrôleurs HTTP appellent les mêmes use
> cases sans partager une ligne de code entre eux. Le domaine et les use cases, eux, se testent sans
> base et sans booter Symfony — c'est le bénéfice le plus concret de l'architecture, et il se mesure
> à chaque exécution.

## Stack

| Composant | Version / choix |
| --- | --- |
| Langage | PHP 8.4 |
| Framework | [Symfony](https://symfony.com) 8.1 |
| Base | PostgreSQL |
| ORM | Doctrine |
| Front | React 18 + Vite + Tailwind |
| Tests | Pest / PHPUnit |
| Architecture | [Deptrac](https://github.com/qossmic/deptrac) + PHPStan niveau max |
| Déploiement | Docker Compose |

## Lancer la démo

```bash
docker compose up --build
```

| Service | URL |
| --- | --- |
| API | http://localhost:8080 |
| Front | http://localhost:5174 |
| Mails (Mailpit) | http://localhost:8026 |

Comptes de démo (mot de passe `password`) : `alice@booking.test`, `bob@booking.test`,
`carol@booking.test`.

> [!TIP]
> Les ports sont décalés par rapport à la version Laravel pour pouvoir lancer les deux en même temps
> (ou cohabiter avec un Postgres/Mailpit local). Ils se règlent dans `docker-compose.yml`.

### Ce qu'il faut regarder dans la démo

1. Connectez-vous avec Alice et ouvrez le planning de la **Salle Everest** : demain, de 11 h à 12 h,
   est occupé.
2. Cliquez dessus. La ressource est complète, donc l'application propose la **liste d'attente** au
   lieu d'afficher une erreur.
3. Bob est déjà en liste d'attente sur ce créneau (c'est le jeu de données de démonstration).
4. Annulez la réservation d'Alice de 11 h : elle est à moins de 24 h, donc **annulée avec pénalité**,
   et Bob est **promu et notifié** dans la même opération. Le mail est visible dans Mailpit.

## Tests

```bash
composer test:domain        # domaine pur, sans booter Symfony
composer test:application   # use cases, adapters en mémoire
composer test:integration   # repository Doctrine sur SQLite
composer test:feature       # API HTTP
composer test:arch          # Deptrac : règles de dépendance
```

| Niveau | Ce qu'il touche |
| --- | --- |
| Domaine | Rien : aucune base, aucun framework démarré. |
| Use cases | Des adapters en mémoire, toujours sans base. |
| Intégration | Le repository Doctrine sur SQLite. |
| Feature | Le contrat de l'API HTTP de bout en bout. |
| Architecture | Les règles de dépendance entre couches. |

PHPStan niveau max sur le domaine et les use cases :

```bash
vendor/bin/phpstan analyse
```

## Organisation

```text
src/
  Domain/          métier pur (repris de la version Laravel)
  Application/     use cases (repris de la version Laravel)
  Infrastructure/  adapters sortants (Doctrine, mailer, horloge)
  UI/              adapters entrants (contrôleurs, commandes console)
```

Le seul fichier qui relie les ports (interfaces du domaine) à leurs implémentations est
`config/services.yaml` — l'équivalent du `DomainServiceProvider` côté Laravel.

## Les autres versions

Le même projet, porté sur d'autres piles techniques. Le domaine et les use cases sont les mêmes
partout ; seuls les adapters changent.

| Version | Dépôt |
| --- | --- |
| Laravel | [poc-hexa-laravel](https://github.com/xPiston/poc-hexa-laravel) |
| Quarkus | [poc-hexa-quarkus](https://github.com/xPiston/poc-hexa-quarkus) |
| Go | [poc-hexa-go](https://github.com/xPiston/poc-hexa-go) |
| AdonisJS | [poc-hexa-adonis](https://github.com/xPiston/poc-hexa-adonis) |
| Laravel for Rust | [poc-hexa-laravel-rust](https://github.com/xPiston/poc-hexa-laravel-rust) |
