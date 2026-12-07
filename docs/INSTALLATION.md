# ECOAGRI — Installer le projet sur un autre PC

Ce guide explique comment reprendre le projet sur un nouvel ordinateur avec XAMPP.

## 1. Sur le PC actuel

1. Copie tout le dossier :

   `C:\xampp\htdocs\ecoagri3`

   vers une clé USB, Google Drive, OneDrive, etc.

2. Si tu veux une base à jour, réexporte-la depuis le PC actuel :

   ```powershell
   & "C:\xampp\mysql\bin\mysqldump.exe" -h 127.0.0.1 -u root ecoagri -r "C:\xampp\htdocs\ecoagri3\database\ecoagri.sql"
   ```

   Le fichier `database\ecoagri.sql` déjà fourni contient toutes les modifications nécessaires.  
   Le fichier `db_migration.sql` n’est plus nécessaire.

## 2. Sur le nouvel PC

1. Installe **XAMPP for Windows** et lance :
   - **Apache**
   - **MySQL**

2. Copie le dossier ici :

   `C:\xampp\htdocs\ecoagri3`

   Le projet doit donc être accessible à :

   `C:\xampp\htdocs\ecoagri3\public\index.php`

3. Crée la base de données :

   - Ouvre `http://localhost/phpmyadmin`
   - Crée une base nommée exactement **`ecoagri`**
   - Sélectionne-la
   - Clique sur **Importer**
   - Choisis le fichier **`database\ecoagri.sql`**
   - Clique sur **Exécuter**

   Alternative en ligne de commande :

   ```cmd
   cmd /c ""C:\xampp\mysql\bin\mysql.exe" -h 127.0.0.1 -u root -e "CREATE DATABASE IF NOT EXISTS ecoagri CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;""
   cmd /c ""C:\xampp\mysql\bin\mysql.exe" -h 127.0.0.1 -u root ecoagri < "C:\xampp\htdocs\ecoagri3\database\ecoagri.sql""
   ```

   Si tu conserves une base `ecoagri` déjà existante, applique uniquement les migrations qui ne l’ont pas encore été, dans cet ordre :

   ```cmd
   cmd /c ""C:\xampp\mysql\bin\mysql.exe" -h 127.0.0.1 -u root ecoagri < "C:\xampp\htdocs\ecoagri3\database\migrations\2026-12-07-conseils-alertes.sql""
   cmd /c ""C:\xampp\mysql\bin\mysql.exe" -h 127.0.0.1 -u root ecoagri < "C:\xampp\htdocs\ecoagri3\database\migrations\2026-12-07-dechets-traitement.sql""
   cmd /c ""C:\xampp\mysql\bin\mysql.exe" -h 127.0.0.1 -u root ecoagri < "C:\xampp\htdocs\ecoagri3\database\migrations\2026-12-07-entreprises-traitement.sql""
   cmd /c ""C:\xampp\mysql\bin\mysql.exe" -h 127.0.0.1 -u root ecoagri < "C:\xampp\htdocs\ecoagri3\database\migrations\2026-12-07-type-dechet.sql""
   cmd /c ""C:\xampp\mysql\bin\mysql.exe" -h 127.0.0.1 -u root --default-character-set=utf8mb4 ecoagri < "C:\xampp\htdocs\ecoagri3\database\migrations\2026-12-07-fix-enum-accents.sql""
   cmd /c ""C:\xampp\mysql\bin\mysql.exe" -h 127.0.0.1 -u root ecoagri < "C:\xampp\htdocs\ecoagri3\database\migrations\2026-12-07-parcelle-photo.sql""
   ```

   La migration `2026-12-07-parcelle-photo.sql` ajoute la colonne `parcelle.photo` (photo du terrain, facultative). Les images sont enregistrées dans `public/uploads/parcelles/` : copie aussi ce dossier si tu changes de PC.

   La migration `2026-12-07-fix-enum-accents.sql` corrige les colonnes ENUM dont les accents avaient été corrompus en `??` (`culture.statut`, `dechet_agricole.statut`, `equipement.etat`, `irrigation.methode`, `source_eau.type`). Sans elle, toute valeur accentuée (« Récolté », « goutte-à-goutte »…) est enregistrée vide. **Toujours importer avec `--default-character-set=utf8mb4`.**

   La migration `2026-12-07-type-dechet.sql` recrée `type_dechet`, y ajoute les types de la page et ceux déjà présents dans les déchets et enchères, puis relie `dechet_agricole.type_dechet` à `type_dechet.nom`.

   Le répertoire des entreprises est stocké dans `entreprise_traitement`. Le dump inclut quatre sociétés de démonstration fictives ; vérifie les prestataires et leurs autorisations avant toute collecte réelle. Un administrateur peut ajouter les sociétés et leurs filières depuis la section « Suivi & valorisation » des déchets agricoles.

4. Si le mot de passe MySQL `root` n’est pas vide sur le nouvel PC, modifie `config\database.php` :

   ```php
   const DB_PASS = 'MOT_DE_PASSE_ROOT';
   ```

5. Ouvre le site dans le navigateur :

   `http://localhost/ecoagri3/public/`

   Important : n’ouvre pas les fichiers en double-cliquant (`file:///`).  
   Pour la base de données, il faut passer par `http://localhost/...`.

## 3. Organisation des fichiers

Le code suit l’architecture **MVC** (Modèle – Vue – Contrôleur) :

```
ecoagri3/
├── config/
│   └── database.php          classe config : connexion PDO unique
├── app/
│   ├── Core/                 noyau du framework
│   │   ├── bootstrap.php     session, configuration, autoload
│   │   ├── helpers.php       fonctions utilitaires (h, app_url, csrf, session…)
│   │   ├── Router.php        table des routes (pages + API) et dispatch
│   │   └── Controller.php    contrôleur de base (render, JSON, entrées, accès)
│   ├── Controllers/          un contrôleur par entité / page (DechetsController…)
│   ├── Models/               accès aux données PDO + règles métier (DechetModel…)
│   └── Views/<gestion>/      vues PHP (HTML)
├── public/                   seul dossier exposé au navigateur
│   ├── index.php             point d’entrée unique (Front Controller)
│   └── assets/<gestion>/     CSS et JavaScript
├── database/                 scripts SQL
├── docs/                     documentation
└── tests/                    tests PHP en ligne de commande
```

Cycle d’une requête :

1. `public/index.php` charge `app/Core/bootstrap.php` puis appelle `Router::dispatch()`.
2. Le **Router** lit `?route=` (page) ou `?route=api&module=…&action=…` (API JSON)
   et appelle la méthode du **Contrôleur** correspondant (table `Router::PAGES` / `Router::API`).
3. Le **Contrôleur** valide les données, appelle le **Modèle** (requêtes PDO préparées),
   puis affiche une **Vue** (`render`) ou renvoie du JSON (`success` / `fail`).

Convention des méthodes de contrôleur : `index` (page), `all` (liste), `show`,
`store` (création), `update` (modification), `destroy` (suppression).

Pour ajouter une action : créer la méthode dans le contrôleur, la déclarer dans
`app/Core/Router.php`, puis lancer `php tests/controller_auth_test.php`
(le test vérifie que chaque route pointe vers une méthode existante).

## 4. Comptes de test

Après import de `ecoagri.sql`, ces comptes existent :

| Rôle | Email | Mot de passe |
|---|---|---|
| Administrateur | `laith.mansour@esprit.tn` | `laithlaith123.` |
| Agriculteur | `clair@ecoagri.test` | `bibbib123` |

## 5. Vérification rapide

- Page d’accueil : `http://localhost/ecoagri3/public/`
- Connexion : `http://localhost/ecoagri3/public/index.php?route=login`
- Dashboard : `http://localhost/ecoagri3/public/index.php?route=dashboard`
- Parcelles (Front Office) : `http://localhost/ecoagri3/public/index.php?route=parcelles`
- Back Office (administrateur) : `http://localhost/ecoagri3/public/index.php?route=admin`
  - après connexion, un administrateur arrive directement sur le Back Office (les autres rôles sur le Dashboard)
  - pages : `admin-parcelles`, `admin-irrigation`, `admin-equipements`, `admin-dechets`, `admin-marketplace`, `admin-conseils`, `users`
  - mise en page commune : `app/Views/admin/_layout_top.php` et `_layout_bottom.php` (même charte que le Front Office)
  - données : `AdminModel` (requêtes avec jointures) · contrôleur : `AdminController`
  - styles et comportements : `public/assets/admin/css/admin.css`, `public/assets/admin/js/admin.js`
- Tests : `php tests\parcelle_entity_test.php` et `php tests\controller_auth_test.php`
- phpMyAdmin : `http://localhost/phpmyadmin`

Les données de la base `ecoagri` sont transférées via `database\ecoagri.sql`.
