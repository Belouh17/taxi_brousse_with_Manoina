# Flight PHP Skeleton App

Use this skeleton application to quickly setup and start working on a new Flight PHP application. This application uses the latest version of Flight PHP v3.

This skeleton is designed to be AI-friendly out of the box, with predefined instructions files for popular AI coding assistants such as GitHub Copilot, Cursor, and Windsurf. This helps streamline development and ensures your project is ready for modern, AI-assisted workflows.

This skeleton application was built for Composer. You also could download a zip of this repo, downloading a zip of the [flightphp/core](https://github.com/flightphp/core) repo, and manually autoload the files by running `require('flight/autoload.php')` in your `app/config/# FlightPHP Skeleton Project Instructions

This document provides guidelines and best practices for structuring and developing a project using the FlightPHP framework.

## Installation

Run this command from the directory in which you want to install your new Flight PHP application. (this will require PHP 7.4 or newer)

```bash
composer create-project flightphp/skeleton cool-project-name
```

Replace `cool-project-name` with the desired directory name for your new application.

After you create the project, make sure you go to the `app/config/config.php` and `app/config/services.php` and uncomment the lines related to the database you want to use before you get started.

> _Tip: This skeleton includes configuration files for AI coding assistants (Copilot, Cursor, Windsurf) to help you get the most out of AI-driven development tools from the start._

### Robust Setup of the Application

This skeleton will come with 2 versions of a starter application. The robust version is a fully structured application meant for projects that you anticipate will be a bigger size. This is setup with object oriented programming in mind so that it is easier to unit test and scale your project with multiple developers (or make it easier on yourself).

The robust version adds an `app/` directory where everything has a basic structure. This is how this skeleton is configured by default.meant

### Simple Setup of the Application

This is basically a single file application. The only exception to this is the config file which is still in the `app/config/` directory. This is a good starting point for smaller projects or projects that you don't anticipate will grow much.

To use the simple version, you'll need to move the `index-simple.php` file to the `public/` directory and rename it to `index.php`. You can delete any other controllers, views, or config files (except the `config.php` file of course).

With the simple setup, there is two very import security steps to be aware of. 
- **DO NOT SAVE SENSITIVE CREDENTIALS TO THE `index.php` FILE**. 
- **DO NOT COMMIT ANY TYPE OF SENSITIVE CREDENTIALS TO YOUR REPOSITORY**.

This is what the config file is for. If you need to save sensitive credentials, save them to the config file and then reference them in the `index.php` file.

## Running the Application

### No Dependency Setup

To run the application in development, you can run these commands 

```bash
cd cool-project-name
composer start
```

After that, open `http://localhost:8000` in your browser.

__Note: If you run into an error similar to this `Failed to listen on localhost:8000 (reason: Address already in use)` then you'll need to change the port that the application is running on. You can do this by editing the `composer.json` file and changing the port in the `scripts.start` key.__

### Gestion des données de taxis

The application uses SQLite by default at `app/database.sqlite`. On first startup, if this file does not exist, the application creates it and loads the tables from `schema.sql`.

To initialize the database manually from the project root:

```bash
sqlite3 app/database.sqlite < schema.sql
```

`schema.sql` drops and recreates its tables. Run the command only for a new database; back up existing data first.

To add the demonstration records after the schema has been initialized:

```bash
sqlite3 app/database.sqlite < seed.sql
```

The seed can be run again without deleting records. Its local-only demo accounts are `demo.admin@taxi.test` / `TaxiAdmin2026!`, `demo.gestionnaire@taxi.test` / `TaxiManager2026!`, and `demo.utilisateur@taxi.test` / `TaxiUser2026!`. Change these passwords and do not use the demo accounts in production.

Open `http://localhost:8000/inscription` to create an account or `/connexion` to sign in. Successful registration and login redirect to `/accueil`; use the navigation form to sign out. New accounts always receive the `utilisateur` role. To grant manager access for development, update the role directly in SQLite:

```bash
sqlite3 app/database.sqlite "UPDATE utilisateur SET role = 'administrateur' WHERE email = 'your-email@example.com';"
```

Role checks are applied on the server for every application route. Regular users can manage passagers and their own reservations; vehicle, chauffeur, and fee management requires the manager or administrator role.

The reservation list supports text search, status/date filters, server-side sorting, and pagination; its URL preserves the selected filters. Cancelling a reservation keeps its history and releases its seat. Reservations with payments cannot be cancelled. Passagers use logical deletion (`date_suppression`); definitive deletion of vehicles, chauffeurs, and fees is administrator-only and is blocked when foreign-key relationships prevent it.

The authenticated home page is a dashboard with a selectable date range (up to 366 days), planned departures, reservation counts, received payments, and a daily payments chart. Regular users see their own reservation and payment totals; manager and administrator roles see system-wide totals.

The dashboard also flags planned departures with three or fewer seats available and reservations left pending for more than 24 hours. These counts are queried from SQLite and link to filtered calendar and reservation lists. In this application, seat availability is used instead of product stock because there is no product inventory.

Passenger soft-deletions appear in `/corbeille`. Managers can restore passengers; only administrators can permanently delete a passenger, and the database's reservation history prevents permanent deletion of linked passengers. Restore and permanent-delete actions are recorded in the administrator journal. User preferences for French or English navigation/dashboard labels and visibility of dashboard alerts are saved in SQLite and follow the account across browsers after login. Notifications currently mean dashboard alerts only; no email or push notifications are sent.

### État des fonctions du niveau 3, partie 2

- **Terminé dans le code :** corbeille/restauration des passagers, journalisation, alertes de départs presque complets et de réservations en attente depuis 24 h, préférences de langue et affichage des alertes.
- **Terminé dans le code pour la création de réservation :** état en ligne/hors ligne, saisie conservée en cas d'échec réseau, nouvel essai avec le même jeton (valide une heure) et unicité serveur pour éviter un doublon.
- **À tester en navigateur :** permissions effectives, parcours de restauration/suppression, persistance des préférences après reconnexion depuis un autre navigateur, coupure réseau réelle, affichage téléphone/ordinateur et scénarios de démonstration. La reprise réseau n'est actuellement branchée que sur le formulaire de création de réservation.
- **À faire :** reprise réseau sur les autres formulaires; traduction des écrans secondaires; vérification/documentation complète des recherches et du jalon final.

Use these pages to list, add, view, edit, and delete records:

- `http://localhost:8000/calendrier` (public monthly calendar of upcoming departures)
- `http://localhost:8000/passagers` (with pagination and logical deletion)
- `http://localhost:8000/chauffeurs`
- `http://localhost:8000/voitures`
- `http://localhost:8000/types-vehicules` (catégories de véhicules)
- `http://localhost:8000/reservations`
- `http://localhost:8000/frais`

Foreign-key enforcement is enabled on the SQLite connection. Reservation and fee forms require their related passager, user, departure, and fee-type records to exist first. The SQLite file path can be changed in `app/config/config.php`.

### Sécurité du compte et traçabilité

- Mot de passe oublié : `/mot-de-passe-oublie`
- Vérification de l'e-mail : lien envoyé à l'inscription, renvoi depuis `/profil`
- Journal administrateur : `/admin/journal`
- Les liens de réinitialisation et de vérification sont simulés dans `log/security-links.log` en environnement local; ce fichier est ignoré par Git et ne doit pas être publié.
- Les jetons sont stockés hachés avec SHA-256 ; ils expirent après 30 minutes pour le mot de passe et 24 heures pour l'e-mail.
- Les demandes de réinitialisation sont limitées à 3 par adresse pendant 15 minutes.

### Docker Setup

You can [install Docker](https://docs.docker.com/engine/install/) and use `docker-compose` to run the app with `docker`, so you can run these commands:
```bash
cd cool-project-name
docker-compose up -d
# or if a newer version of docker
docker compose up -d
```
After that, open `http://localhost:8000` in your browser.

### Vagrant Setup
You can [install Vagrant](https://vagrantup.com/download) and a provider like [VirtualBox](https://www.virtualbox.org/wiki/Downloads) and use simple run the following command to bring up an environment with PHP/MariaDB already setup based on [n0nag0n/firefly](https://github.com/n0nag0n/firefly)

```bash
cd cool-project-name
vagrant up
```

After that, open `http://localhost:8000` in your browser.

## Project Structure

This skeleton is organized for clarity and maintainability, and is also structured to be easily navigable by AI coding assistants. The following layout is recommended:

```
project-root/
│
├── app/                # Application-specific code
│   ├── controllers/    # Route controllers (e.g., HomeController.php)
│   ├── middlewares/    # Custom middleware classes/functions
│   ├── models/         # Data models (if needed)
│   ├── utils/          # Utility/helper functions
│   ├── views/          # View templates (if using)
│   └── commands/       # Custom CLI commands for Runway
│
├── public/             # Web root (index.php, assets, etc.)
│
├── config/             # Configuration files (database, app settings, routes)
│
├── vendor/             # Composer dependencies
│
├── tests/              # Unit and integration tests
│
├── composer.json       # Composer config
│
└── README.md           # Project overview
```

> _Predefined instructions for AI tools are included in this skeleton, making it easier for AI assistants to understand and help you with this structure._

## Do it!
That's it! Go build something flipping sweet!
