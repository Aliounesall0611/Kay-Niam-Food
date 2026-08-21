# PostgreSQL — Kaay Niam Food

## Prérequis

- PostgreSQL 15 ou une version ultérieure prise en charge par l'hébergeur.
- Extension PHP `pdo_pgsql` activée (elle est déjà disponible dans cet environnement).
- Une base et un utilisateur dédiés à l'application.

## Création recommandée

À exécuter avec un compte administrateur PostgreSQL, en remplaçant le mot de passe :

```sql
CREATE ROLE kaay_niam_app WITH LOGIN PASSWORD 'MOT_DE_PASSE_FORT';
CREATE DATABASE kaay_niam OWNER kaay_niam_app ENCODING 'UTF8';
```

Le compte applicatif ne doit pas être superutilisateur.

## Configuration Laravel

Copier les valeurs PostgreSQL de `.env.example` vers `.env`, puis adapter les secrets :

```dotenv
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=kaay_niam
DB_USERNAME=kaay_niam_app
DB_PASSWORD=MOT_DE_PASSE_FORT
DB_SSLMODE=prefer
```

En production, utiliser `DB_SSLMODE=require` lorsque l'hébergeur fournit TLS.

## Installation du schéma

```bash
php artisan config:clear
php artisan migrate --force
php artisan db:seed --force
```

En environnement local ou de test, le seeder ajoute le catalogue initial, les paramètres officiels et deux comptes internes :

- administrateur : `admin@gmail.com` ;
- secrétaire : `secretaire@gmail.com`.

Les mots de passe de démonstration sont définis dans `StaffSeeder`. Ce seeder refuse de s'exécuter en production afin que ces identifiants faibles ne puissent pas être déployés accidentellement. En production, créer l'administrateur avec `php artisan app:create-admin`, puis créer ou promouvoir le secrétaire depuis une procédure sécurisée.

## Sauvegarde

```bash
pg_dump --format=custom --no-owner --file=kaay_niam.backup kaay_niam
```

## Restauration

```bash
pg_restore --clean --if-exists --no-owner --dbname=kaay_niam kaay_niam.backup
```

Tester régulièrement la restauration sur une base séparée.
