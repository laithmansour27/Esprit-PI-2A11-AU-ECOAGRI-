# ECOAGRI — Installer le projet sur un autre PC

Ce guide explique comment reprendre le projet sur un nouvel ordinateur avec XAMPP.

## 1. Sur le PC actuel

1. Copie tout le dossier du projet, par exemple :

   `C:\xampp\htdocs\Irrigation\Irrigation`

   vers une clé USB, Google Drive, OneDrive, etc.

2. Le fichier `database\ecoagri.sql` contient la structure de la base, sans données de comptes ni données personnelles. Ne remplace pas ce fichier par un export complet de la base avant de partager le projet.

## 2. Sur le nouvel PC

1. Installe **XAMPP for Windows** et lance :
   - **Apache**
   - **MySQL**

2. Copie le projet dans un dossier sous `C:\xampp\htdocs`, par exemple :

   `C:\xampp\htdocs\Irrigation\Irrigation`

   Le projet doit donc être accessible à :

   `C:\xampp\htdocs\Irrigation\Irrigation\public\index.php`

3. Crée la base de données :

   - Ouvre `http://localhost/phpmyadmin`
   - Crée une base nommée exactement **`ecoagri`**
   - Sélectionne-la
   - Clique sur **Importer**
   - Choisis le fichier **`database\ecoagri.sql`** du projet
   - Clique sur **Exécuter**

   Alternative en ligne de commande :

   ```cmd
   cmd /c ""C:\xampp\mysql\bin\mysql.exe" -h 127.0.0.1 -u root -e "CREATE DATABASE IF NOT EXISTS ecoagri CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;""
   cmd /c ""C:\xampp\mysql\bin\mysql.exe" -h 127.0.0.1 -u root ecoagri < "C:\xampp\htdocs\Irrigation\Irrigation\database\ecoagri.sql""
   ```

   Le dump SQL fournit uniquement la structure et ne contient pas de données de comptes. Importe-le dans une base vide. Si tu utilises une base existante, sauvegarde-la et vérifie son schéma avant toute modification.

4. Si le mot de passe MySQL `root` n’est pas vide sur le nouvel PC, modifie `app\Core\bootstrap.php` :

   ```php
   self::$pdo = new PDO(
       'mysql:host=127.0.0.1;dbname=ecoagri;charset=utf8mb4',
       'root',
       'MOT_DE_PASSE_ROOT'
   );
   ```

5. Ouvre le site dans le navigateur :

   `http://localhost/Irrigation/Irrigation/public/`

   Important : n’ouvre pas les fichiers en double-cliquant (`file:///`).
   Pour la base de données, il faut passer par `http://localhost/...`.

## 3. Organisation des fichiers

Le code actif suit une organisation MVC :

- `app\Controllers` : contrôleurs
- `app\Models` : modèles
- `app\Views` : vues PHP
- `app\Core` : services et composants partagés
- `public\assets\irrigation` : CSS et JavaScript
- `public\assets\shared` : ressources partagées
- `database` : scripts SQL
- `docs` : documentation

`public\index.php` est le point d’entrée unique de l’application.

## 4. Vérification rapide

- Irrigation : `http://localhost/Irrigation/Irrigation/public/`
- phpMyAdmin : `http://localhost/phpmyadmin`

Seule la structure de la base `ecoagri` est fournie dans `database\ecoagri.sql`.
