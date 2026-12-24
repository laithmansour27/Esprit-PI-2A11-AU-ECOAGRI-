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
   ```

   La migration `2026-12-07-type-dechet.sql` recrée `type_dechet`, y ajoute les types de la page et ceux déjà présents dans les déchets et enchères, puis relie `dechet_agricole.type_dechet` à `type_dechet.nom`.

   Le répertoire des entreprises est stocké dans `entreprise_traitement`. Le dump inclut quatre sociétés de démonstration fictives ; vérifie les prestataires et leurs autorisations avant toute collecte réelle. Les sociétés et leurs filières peuvent être ajoutées depuis la section « Suivi & valorisation » des déchets agricoles.

4. Si le mot de passe MySQL `root` n’est pas vide sur le nouvel PC, modifie `app\Core\bootstrap.php` :

   ```php
   self::$pdo = new PDO(
       'mysql:host=127.0.0.1;dbname=ecoagri;charset=utf8mb4',
       'root',
       'MOT_DE_PASSE_ROOT'
   );
   ```

5. Ouvre le site dans le navigateur :

   `http://localhost/ecoagri3/public/`

   Important : n’ouvre pas les fichiers en double-cliquant (`file:///`).
   Pour la base de données, il faut passer par `http://localhost/...`.

## 3. Organisation des fichiers

Le module Déchets agricoles réunit son contrôleur, ses modèles et sa vue dans un seul fichier :

- `app\Features\dechets.php` : contrôleur, modèles et vue du module déchets
- `app\Core` : services et composants partagés
- `public\assets\dechets` : CSS et JavaScript du module déchets
- `database` : scripts SQL
- `docs` : documentation

`public\index.php` est le point d’entrée unique du module déchets et de son API. La connexion n’est pas requise : les pages et les opérations de l’API sont accessibles sans compte.

## 4. Vérification rapide

- Déchets agricoles : `http://localhost/ecoagri3/public/index.php?route=dechets`
- phpMyAdmin : `http://localhost/phpmyadmin`

Les données de la base `ecoagri` sont transférées via `database\ecoagri.sql`.
