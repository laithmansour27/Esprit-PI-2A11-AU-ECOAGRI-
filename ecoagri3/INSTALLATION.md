# ECOAGRI — Installer le projet sur un autre PC

Ce guide explique comment reprendre le projet sur un nouvel ordinateur avec XAMPP.

## 1. Sur le PC actuel

1. Copie tout le dossier :

   `C:\xampp\htdocs\ecoagri3`

   vers une clé USB, Google Drive, OneDrive, etc.

2. Si tu veux une base à jour, réexporte-la depuis le PC actuel :

   ```powershell
   & "C:\xampp\mysql\bin\mysqldump.exe" -h 127.0.0.1 -u root ecoagri -r "C:\xampp\htdocs\ecoagri3\ecoagri.sql"
   ```

   Le fichier `ecoagri.sql` déjà fourni contient toutes les modifications nécessaires.  
   Le fichier `db_migration.sql` n’est plus nécessaire.

## 2. Sur le nouvel PC

1. Installe **XAMPP for Windows** et lance :
   - **Apache**
   - **MySQL**

2. Copie le dossier ici :

   `C:\xampp\htdocs\ecoagri3`

   Le projet doit donc être accessible à :

   `C:\xampp\htdocs\ecoagri3\index.html`

3. Crée la base de données :

   - Ouvre `http://localhost/phpmyadmin`
   - Crée une base nommée exactement **`ecoagri`**
   - Sélectionne-la
   - Clique sur **Importer**
   - Choisis le fichier **`ecoagri.sql`**
   - Clique sur **Exécuter**

   Alternative en ligne de commande :

   ```cmd
   cmd /c ""C:\xampp\mysql\bin\mysql.exe" -h 127.0.0.1 -u root -e "CREATE DATABASE IF NOT EXISTS ecoagri CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;""
   cmd /c ""C:\xampp\mysql\bin\mysql.exe" -h 127.0.0.1 -u root ecoagri < "C:\xampp\htdocs\ecoagri3\ecoagri.sql""
   ```

4. Si le mot de passe MySQL `root` n’est pas vide sur le nouvel PC, modifie `config.php` :

   ```php
   self::$pdo = new PDO(
       'mysql:host=127.0.0.1;dbname=ecoagri;charset=utf8mb4',
       'root',
       'MOT_DE_PASSE_ROOT'
   );
   ```

5. Ouvre le site dans le navigateur :

   `http://localhost/ecoagri3/index.html`

   Important : n’ouvre pas les fichiers en double-cliquant (`file:///`).  
   Pour la base de données, il faut passer par `http://localhost/...`.

## 3. Comptes de test

Après import de `ecoagri.sql`, ces comptes existent :

| Rôle | Email | Mot de passe |
|---|---|---|
| Administrateur | `laith.mansour@esprit.tn` | `laithlaith123.` |
| Agriculteur | `clair@ecoagri.test` | `bibbib123` |

## 4. Vérification rapide

- Page d’accueil : `http://localhost/ecoagri3/index.html`
- Connexion : `http://localhost/ecoagri3/login.html`
- Dashboard après connexion : `http://localhost/ecoagri3/dashboard.php`
- phpMyAdmin : `http://localhost/phpmyadmin`

Si les pages `.html` affichent un message « Mode hors ligne », c’est normal : elles utilisent le stockage local du navigateur. Pour utiliser MySQL, connecte-toi et utilise les pages `.php`.

## 5. Remarque

Les données `localStorage` ne sont pas copiées d’un PC à l’autre.  
Seules les données de la base `ecoagri` sont transférées via `ecoagri.sql`.
