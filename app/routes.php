<?php
/** Routes de l'application : Front Office public et espace privé protégé. */
return [
    // FRONT OFFICE : pages publiques
    'GET /' => ['HomeController', 'index'],
    'GET /projet' => ['HomeController', 'project'],
    'GET /services' => ['HomeController', 'services'],
    'GET /equipements' => ['HomeController', 'equipments'],
    'GET /irrigation' => ['HomeController', 'irrigation'],
    'GET /dechets' => ['HomeController', 'waste'],
    'GET /marketplace' => ['MarketplaceController', 'marketplaceOverview'],
    'GET /marketplace/catalogue' => ['MarketplaceController', 'marketplace'],
    'GET /marketplace/produit' => ['MarketplaceController', 'productDetail'],
    'GET /produit' => ['MarketplaceController', 'productDetail'],
    'GET /encheres' => ['MarketplaceController', 'auctions'],
    'GET /enchere' => ['MarketplaceController', 'productDetail'],
    'GET /vendeur' => ['MarketplaceController', 'sellerProfile'],
    'GET /favoris' => ['MarketplaceController', 'favorites'],
    'GET /notifications' => ['MarketplaceController', 'notifications'],
    'POST /marketplace/publier' => ['MarketplaceController', 'publishProduct'],
    'POST /marketplace/panier/commander' => ['MarketplaceController', 'orderCart'],
    'POST /marketplace/commander' => ['MarketplaceController', 'orderProduct'],
    'POST /produit/commander' => ['MarketplaceController', 'orderProduct'],
    'POST /marketplace/commentaire/ajouter' => ['MarketplaceController', 'addComment'],
    'POST /produit/commentaire/ajouter' => ['MarketplaceController', 'addComment'],
    'POST /marketplace/offre/soumettre' => ['MarketplaceController', 'submitOffer'],
    'POST /marketplace/offre/annuler' => ['MarketplaceController', 'cancelOffer'],
    'POST /marketplace/enchere/encherir' => ['MarketplaceController', 'placeBid'],
    'POST /marketplace/avis/ajouter' => ['MarketplaceController', 'submitReview'],
    'POST /marketplace/favoris/toggle' => ['MarketplaceController', 'toggleFavorite'],
    'POST /marketplace/notifications/lire' => ['MarketplaceController', 'markNotificationsRead'],

    // AUTHENTIFICATION
'GET /connexion' => ['UserController', 'login'],
'POST /connexion' => ['UserController', 'login'],
'GET /inscription' => ['UserController', 'register'],
'POST /inscription' => ['UserController', 'register'],
'POST /deconnexion' => ['UserController', 'logout'],

    // ESPACE PRIVÉ COMMUN : le rôle est contrôlé dans chaque contrôleur.
    'GET /espace/dashboard' => ['DashboardController', 'index'],
    'GET /espace/module' => ['DashboardController', 'module'],
    'GET /espace/profil' => ['ProfileController', 'index'],
    'POST /espace/profil' => ['ProfileController', 'update'],
    'GET /espace/irrigation' => ['IrrigationController', 'index'],
    'POST /espace/irrigation/api' => ['IrrigationController', 'handle'],
    'GET /espace/dechets' => ['DechetsController', 'index'],
    'POST /espace/dechets/api' => ['DechetsApiController', 'handle'],

    // GESTION DES ÉQUIPEMENTS
    'GET /espace/equipements' => ['EquipementController', 'index'],
    'POST /espace/equipements/creer' => ['EquipementController', 'create'],
    'POST /espace/equipements/modifier' => ['EquipementController', 'update'],
    'POST /espace/equipements/supprimer' => ['EquipementController', 'delete'],

    // GESTION DES MAINTENANCES
    'POST /espace/maintenances/creer' => ['MaintenanceController', 'create'],
    'POST /espace/maintenances/modifier' => ['MaintenanceController', 'update'],
    'POST /espace/maintenances/supprimer' => ['MaintenanceController', 'delete'],
    // CONSEILS & ALERTES : Front Office (fil public, interactions des membres connectés)
    'GET /conseils' => ['ConseilController', 'feed'],
    'GET /conseils/detail' => ['ConseilController', 'detail'],
    'POST /conseils/publier' => ['ConseilController', 'publier'],
    'GET /conseils/modifier' => ['ConseilController', 'modifier'],
    'POST /conseils/modifier' => ['ConseilController', 'modifier'],
    'POST /conseils/supprimer' => ['ConseilController', 'supprimer'],
    'POST /conseils/repondre' => ['ConseilController', 'repondre'],
    'POST /conseils/aimer' => ['ConseilController', 'aimer'],
    'POST /conseils/chatbot' => ['ConseilController', 'chatbot'],
    'GET /conseils/notifications' => ['ConseilController', 'notifications'],
    'POST /conseils/notifications' => ['ConseilController', 'notifications'],
    'GET /conseils/notification' => ['ConseilController', 'lire'],

    // CONSEILS & ALERTES : fil privé et gestion des publications
    'GET /espace/conseils/fil' => ['ConseilController', 'privateFeed'],
    'POST /espace/conseils/publier' => ['ConseilController', 'publierBackOffice'],
    'POST /espace/conseils/fil/supprimer' => ['ConseilController', 'supprimerBackOffice'],
    'GET /espace/conseils/fil/modifier' => ['ConseilController', 'modifierBackOffice'],
    'POST /espace/conseils/fil/modifier' => ['ConseilController', 'modifierBackOffice'],
    'GET /espace/conseils' => ['ConseilController', 'index'],
    'GET /espace/conseils/ajouter' => ['ConseilController', 'create'],
    'POST /espace/conseils/ajouter' => ['ConseilController', 'create'],
    'GET /espace/conseils/modifier' => ['ConseilController', 'edit'],
    'POST /espace/conseils/modifier' => ['ConseilController', 'edit'],
    'POST /espace/conseils/supprimer' => ['ConseilController', 'delete'],
    'GET /espace/conseils/reponses' => ['ConseilController', 'reponses'],
    'POST /espace/conseils/reponses/ajouter' => ['ConseilController', 'addReponse'],
    'POST /espace/conseils/reponses/supprimer' => ['ConseilController', 'deleteReponse'],
    'GET /espace/conseils/moderation' => ['ConseilController', 'moderation'],
    'POST /espace/conseils/moderer' => ['ConseilController', 'moderer'],
    // PARCELLES & CULTURES : Front Office (vitrine publique, lecture seule)
    'GET /parcelles' => ['ParcelleController', 'decouvrir'],
    'GET /parcelles/image3d' => ['ParcelleController', 'image3d'],

    // PARCELLES & CULTURES : espace privé (agriculteur / administrateur)
    'GET /espace/parcelles' => ['ParcelleController', 'index'],
    'POST /espace/parcelles/lister' => ['ParcelleApiController', 'listerParcelles'],
    'POST /espace/parcelles/creer' => ['ParcelleApiController', 'creerParcelle'],
    'POST /espace/parcelles/modifier' => ['ParcelleApiController', 'modifierParcelle'],
    'POST /espace/parcelles/supprimer' => ['ParcelleApiController', 'supprimerParcelle'],
    'POST /espace/parcelles/restaurer' => ['ParcelleApiController', 'restaurerParcelle'],
    'POST /espace/cultures/creer' => ['ParcelleApiController', 'creerCulture'],
    'POST /espace/cultures/modifier' => ['ParcelleApiController', 'modifierCulture'],
    'POST /espace/cultures/supprimer' => ['ParcelleApiController', 'supprimerCulture'],

    // Fonctionnalités administrateur

    'GET /admin/utilisateurs' => ['UserController', 'index'],
    'GET /admin/utilisateurs/ajouter' => ['UserController', 'create'],
    'POST /admin/utilisateurs/ajouter' => ['UserController', 'create'],
    'GET /admin/utilisateurs/modifier' => ['UserController', 'edit'],
    'POST /admin/utilisateurs/modifier' => ['UserController', 'edit'],
    'POST /admin/utilisateurs/supprimer' => ['UserController', 'delete'],
    'GET /admin/base-de-donnees' => ['DatabaseController', 'index'],

];
