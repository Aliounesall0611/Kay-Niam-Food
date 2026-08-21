# Mise en production — Kaay Niam Food

Ce dossier contient des modèles à adapter au serveur réel. Il ne contient aucun secret.

## 1. Prérequis du serveur

- Ubuntu LTS, Nginx, PHP 8.2 ou supérieur avec FPM et les extensions requises par Laravel.
- PostgreSQL, Node.js LTS et Composer 2.
- Un domaine pointant vers le serveur et un certificat TLS valide.
- Un utilisateur PostgreSQL propre à l'application, limité à sa seule base.

Le répertoire public de Nginx doit impérativement être `public/`, jamais la racine du projet.

## 2. Configuration

1. Copier `.env.production.example` vers `.env` sur le serveur.
2. Générer `APP_KEY` avec `php artisan key:generate`.
3. Remplacer chaque valeur factice et saisir les secrets uniquement sur le serveur.
4. Vérifier `APP_DEBUG=false`, HTTPS, les hôtes autorisés, PostgreSQL et l'envoi d'e-mails.
5. Garder `.env` hors du dépôt et limiter sa lecture à l'utilisateur du service.

Ne jamais utiliser les identifiants de démonstration des seeders en production. Créer des mots de passe uniques et longs avant l'ouverture au public.

## 3. Première installation

Depuis une version identifiée du code :

```text
composer install --no-dev --prefer-dist --optimize-autoloader
npm ci
npm run build
php artisan storage:link
php artisan migrate --force
php artisan optimize
php artisan app:security-check
```

Donner à l'utilisateur du serveur web l'accès en écriture uniquement à `storage/` et `bootstrap/cache/`. Installer ensuite les modèles Nginx, systemd et cron de ce dossier après avoir adapté domaine, chemins et version PHP.

## 4. Mise à jour sans risque

1. Activer le mode maintenance ou utiliser une stratégie de versions avec lien `current`.
2. Exécuter et vérifier `php artisan app:backup-database` avant toute migration.
3. Installer les dépendances et compiler les ressources dans la nouvelle version.
4. Lancer `php artisan migrate --force`, puis `php artisan optimize`.
5. Redémarrer proprement les workers avec `php artisan queue:restart`.
6. Tester `/health/live`, puis `/health/ready`, avant de rendre la version accessible.

Le point `/health/live` confirme que PHP/Laravel répond. `/health/ready` vérifie également la base et le cache; il renvoie seulement un état générique et jamais les détails d'une panne.

## 5. Tâches permanentes

- Le service systemd maintient le worker de file d'attente actif.
- Une seule entrée cron appelle le planificateur Laravel chaque minute.
- La sauvegarde PostgreSQL est planifiée à 02 h 30 (heure de Dakar) quand `BACKUP_ENABLED=true`.
- Superviser l'espace disque, les journaux, les erreurs HTTP, les files en échec et l'expiration TLS.

Copier régulièrement les sauvegardes chiffrées vers un stockage extérieur au serveur. Définir une politique de conservation adaptée et tester une restauration sur une base isolée au moins une fois par mois.

## 6. Restauration contrôlée

Une restauration remplace des données : elle doit être autorisée, testée et précédée d'une sauvegarde de l'état courant. Sur une base isolée, utiliser l'outil PostgreSQL `pg_restore` avec le fichier `.dump`, vérifier le nombre de commandes, clients et paiements, puis seulement planifier la bascule. Ne jamais restaurer directement sur la production sans fenêtre de maintenance et procédure de retour arrière.

## 7. Contrôle final

- Tests automatisés réussis et sauvegarde vérifiée.
- Domaine HTTPS, renouvellement TLS et redirection HTTP validés.
- `APP_DEBUG=false`, pages d'erreur génériques et journaux protégés.
- Administrateur et secrétaire dotés de mots de passe de production.
- Commande test réalisée de bout en bout : compte client, panier, validation, appel, paiement et notification.
- Procédure de restauration effectivement testée.
