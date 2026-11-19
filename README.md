# AgriSaaS - Gestion d'exploitation maraichere (Laravel)

Projet individuel L3 SIO - Framework PHP / Laravel - ESMIA 2026.
Exploitation : maraichage. Module specialise : traitements phytosanitaires.
Contrainte metier : delai avant recolte (DAR) apres un traitement.

## Installation

    git clone https://github.com/ManatsoaTony/agri-saas.git
    cd agri-saas
    composer install
    npm install
    cp .env.example .env
    php artisan key:generate

## Configuration et base de donnees

La base par defaut est SQLite (extension php8.3-sqlite3 requise).

    touch database/database.sqlite
    php artisan migrate:fresh --seed

Le seeder cree 2 exploitations (isolation des donnees), des utilisateurs, parcelles,
campagnes, intrants, depenses, recettes, recoltes et activites de demonstration.

## Lancement

    npm run dev
    php artisan serve
    php artisan queue:work

Le worker de queue traite les alertes de stock critique (Listener en differe).

## Comptes de demonstration (mot de passe : password)

- admin@a.test : administrateur, exploitation A
- manager@a.test : responsable, exploitation A
- agent@a.test : agent, exploitation A
- manager@b.test : responsable, exploitation B (donnees isolees)

## API REST (Sanctum)

Envoyer l'en-tete Accept: application/json.

- POST /api/login : obtenir un token
- GET /api/intrants?search=&category=&sort=&dir= : liste paginee
- GET /api/intrants/{id} : consultation
- POST /api/intrants : creation (responsable uniquement)
- POST /api/campaigns/{id}/consume : consommation d'un intrant (transaction + verrou)

## Tests

    php artisan test tests/Feature/Agri

Les tests utilisent une base SQLite en memoire (phpunit.xml).
