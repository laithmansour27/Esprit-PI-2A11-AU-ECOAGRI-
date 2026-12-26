# Gestion des utilisateurs ECOAGRI

Cette fonctionnalité est une petite application MVC PHP : `index.php` route les requêtes vers les contrôleurs de `app\Controllers`, les modèles de `app\Models` utilisent MySQL, et les vues sont dans `app\Views`.

## Démarrage avec XAMPP

1. Démarrez Apache et MySQL.
2. Vérifiez que la base `ecoagri` et la table `utilisateur` existent.
3. Vérifiez que la table `utilisateur` possède une colonne `region`. Si elle manque, sélectionnez `ecoagri` dans phpMyAdmin puis importez une fois `..\ecoagri3,vc\database\migrations\2026-12-26-user-registration-region.sql`.
4. Ouvrez `http://localhost/Esprit-PI-2A11-AU-ECOAGRI-/utilisateur/`.

La connexion utilise par défaut `127.0.0.1`, la base `ecoagri` et l’utilisateur MySQL `root` sans mot de passe, comme dans la configuration XAMPP locale du projet. Les valeurs peuvent être remplacées par les variables d’environnement `ECOAGRI_DB_HOST`, `ECOAGRI_DB_NAME`, `ECOAGRI_DB_USER` et `ECOAGRI_DB_PASSWORD`.

L’inscription enregistre les comptes dans MySQL et les mots de passe sont hachés côté serveur. La liste et la suppression de comptes sont réservées au rôle `administrateur`; les utilisateurs déjà présents dans la table peuvent se connecter.
