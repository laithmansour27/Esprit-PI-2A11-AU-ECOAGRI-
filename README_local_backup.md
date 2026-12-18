# ECOAGRI — Application PHP MVC

## Architecture

- `public/` : unique point d'entrée HTTP et ressources statiques. Les dossiers `app/`, `database/`, `docs/` et `tests/` sont protégés par `.htaccess`.
- `app/Controllers/` : reçoit les requêtes, valide les entrées et coordonne les modèles/vues.
- `app/Models/` : accès aux données SQL (PDO) et règles liées aux données.
- `app/Views/front/` : Front Office public.
- `app/Views/private/` : interface privée commune, avec menu adapté au rôle.
- `app/Core/` : routeur, session, authentification, contrôleur de base et connexion PDO.
- `database/schema.sql` : schéma de création de la base pour une nouvelle installation.

## Espaces et rôles

- Visiteur : Front Office, connexion et inscription.
- Administrateur : tableau de bord privé et gestion des utilisateurs.
- Agriculteur : tableau de bord privé, modules autorisés, équipements et maintenances.
- Conseiller : tableau de bord privé, consultation des modules autorisés et conseils.

Le menu est filtré par rôle pour l'ergonomie, mais les droits sont aussi vérifiés côté contrôleur. Cacher un lien n'est jamais considéré comme une protection.

## Installation XAMPP (Windows)

1. Extraire le dossier `ecoagri` dans `C:\xampp\htdocs\`.
2. Démarrer Apache et MySQL dans XAMPP.
3. Ouvrir phpMyAdmin et vérifier que la base `ecoagri` existe et contient les tables attendues. Pour une nouvelle installation seulement, importer `database/schema.sql`. Ne pas réimporter ce fichier dans une base existante sans sauvegarde.
4. Vérifier `app/config/config.php` : hôte `localhost`, base `ecoagri`, utilisateur MySQL et mot de passe. Le DSN utilise le port MySQL par défaut puisque la configuration ne définit pas de port.
5. Vérifier qu’Apache charge `mod_rewrite` et autorise les règles `.htaccess` (`AllowOverride All` pour le dossier `htdocs`).
6. Ouvrir `http://localhost/ecoagri/`. Les routes lisibles sont réécrites vers `public/index.php`.

Si MySQL utilise un port non standard, configurez-le dans le DSN de `app/Core/Database.php` après vérification du port réel dans XAMPP. Aucun port n'est forcé par le projet fourni.

## Routes principales

- Front Office : `/`, `/projet`, `/services`
- Authentification : `/connexion`, `/inscription`, `POST /deconnexion`
- Espace privé : `/espace/dashboard`, `/espace/module?key=...`
- Agriculteur : `/espace/equipements`
- Administrateur : `/admin/utilisateurs`

Les URL sont générées avec `url()` et `route_url()` ; ne pas écrire manuellement `localhost/ecoagri` dans les vues. Le `.htaccess` racine réécrit les routes applicatives vers `public/index.php`, tandis que les fichiers existants (CSS, JS, images) restent servis directement depuis `public/`. L’ancien format `public/index.php?route=...` reste accepté pour compatibilité.

## Tests

Depuis le dossier du projet :

```bash
php -l public/index.php
php -l app/bootstrap.php
php -l app/routes.php
```

Les tests d'intégration qui interrogent MySQL doivent être exécutés avec un PHP CLI qui dispose de `pdo_mysql` et une base de test. Ne pas exécuter de tests CRUD sur la base de production ou sur des données importantes.
