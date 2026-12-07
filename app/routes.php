<?php
/** Routes de l'application : Front Office public et espace privé protégé. */
return [
    // FRONT OFFICE : pages publiques
    'GET /' => ['HomeController', 'index'],
    'GET /projet' => ['HomeController', 'project'],
    'GET /services' => ['HomeController', 'services'],

    // AUTHENTIFICATION
'GET /connexion' => ['UserController', 'login'],
'POST /connexion' => ['UserController', 'login'],
'GET /inscription' => ['UserController', 'register'],
'POST /inscription' => ['UserController', 'register'],
'POST /deconnexion' => ['UserController', 'logout'],

    // ESPACE PRIVÉ COMMUN : le rôle est contrôlé dans chaque contrôleur.
    'GET /espace/dashboard' => ['DashboardController', 'index'],
    'GET /espace/module' => ['DashboardController', 'module'],

    // GESTION DES ÉQUIPEMENTS
    'GET /espace/equipements' => ['EquipementController', 'index'],
    'POST /espace/equipements/creer' => ['EquipementController', 'create'],
    'POST /espace/equipements/modifier' => ['EquipementController', 'update'],
    'POST /espace/equipements/supprimer' => ['EquipementController', 'delete'],

    // GESTION DES MAINTENANCES
    'POST /espace/maintenances/creer' => ['MaintenanceController', 'create'],
    'POST /espace/maintenances/modifier' => ['MaintenanceController', 'update'],
    'POST /espace/maintenances/supprimer' => ['MaintenanceController', 'delete'],

    // Fonctionnalités administrateur
    'GET /admin/utilisateurs' => ['UserController', 'index'],
    'GET /admin/utilisateurs/ajouter' => ['UserController', 'create'],
    'POST /admin/utilisateurs/ajouter' => ['UserController', 'create'],
    'GET /admin/utilisateurs/modifier' => ['UserController', 'edit'],
    'POST /admin/utilisateurs/modifier' => ['UserController', 'edit'],
    'POST /admin/utilisateurs/supprimer' => ['UserController', 'delete'],

];
