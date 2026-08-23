# Déploiement Render avec Supabase

Le service est décrit par `render.yaml` à la racine. Render construit `Dockerfile`, sert uniquement `public/` sur le port 10000 et surveille `/health/live`.

## Valeurs secrètes demandées par le Blueprint

- `APP_KEY` : résultat de `php artisan key:generate --show`.
- `APP_URL` : URL HTTPS Render finale, par exemple `https://kaay-niam-food.onrender.com`.
- `DB_URL` : URL **Session Pooler** Supabase, mot de passe correctement encodé.

Render fournit automatiquement son nom d’hôte à l’application. `TRUSTED_HOSTS` ne devient nécessaire que pour ajouter ensuite un domaine personnalisé. Ne jamais enregistrer les secrets dans Git.

## Création

1. Envoyer les fichiers sur la branche `main` de GitHub.
2. Dans Render : **New > Blueprint** puis connecter le dépôt.
3. Laisser le chemin du Blueprint à `render.yaml` et renseigner les quatre secrets.
4. Déployer, puis contrôler `/health/live` et `/health/ready`.

Le conteneur exécute le serveur web, le worker de file et le planificateur. Les migrations non destructives sont appliquées au démarrage avec `php artisan migrate --force`.

## Limite du stockage local

Sur le plan gratuit, le système de fichiers Render est éphémère. Les photos produits sont donc configurées pour Supabase Storage via son interface S3.

Dans Supabase, créer un bucket public nommé `product-images`, puis activer S3 dans **Storage > Settings > S3 Access Keys** et générer une paire de clés réservée au serveur. Renseigner ensuite dans Render :

- `FILESYSTEM_DISK=s3`
- `PRODUCT_IMAGES_DISK=s3`
- `AWS_ACCESS_KEY_ID` et `AWS_SECRET_ACCESS_KEY` avec les clés S3 générées
- `AWS_DEFAULT_REGION` avec la région affichée par Supabase
- `AWS_BUCKET=product-images`
- `AWS_ENDPOINT=https://PROJECT_REF.storage.supabase.co/storage/v1/s3`
- `AWS_URL=https://PROJECT_REF.supabase.co/storage/v1/object/public/product-images`
- `AWS_USE_PATH_STYLE_ENDPOINT=true`

Les clés S3 contournent les politiques RLS : elles doivent rester exclusivement dans les variables secrètes Render et ne jamais être commitées dans Git.

## Vérification après déploiement

- `APP_DEBUG=false` et HTTPS effectif.
- Connexion client, administrateur et secrétaire.
- Création et validation d’une commande.
- Traitement de la file et envoi des courriels.
- Remplacement des mots de passe de démonstration avant ouverture publique.
