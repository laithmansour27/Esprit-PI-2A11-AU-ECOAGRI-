<?php
// One line per page: 'METHOD /url' => [Controller, 'method'].
return [
    'GET /' => ['MarketplaceController', 'index'],
    'GET /marketplace' => ['MarketplaceController', 'marketplace'],
    'GET /marketplace/produit' => ['MarketplaceController', 'productDetail'],
    'GET /produit' => ['MarketplaceController', 'productDetail'],
    'GET /encheres' => ['MarketplaceController', 'auctions'],
    'GET /enchere' => ['MarketplaceController', 'productDetail'],
    'GET /vendeur' => ['MarketplaceController', 'sellerProfile'],
    'GET /favoris' => ['MarketplaceController', 'favorites'],
    'GET /notifications' => ['MarketplaceController', 'notifications'],
    'GET /connexion' => ['MarketplaceController', 'login'],
    'POST /connexion' => ['MarketplaceController', 'login'],
    'GET /inscription' => ['MarketplaceController', 'register'],
    'POST /inscription' => ['MarketplaceController', 'register'],
    'POST /deconnexion' => ['MarketplaceController', 'logout'],
    'GET /deconnexion' => ['MarketplaceController', 'logout'],

    // Public Marketplace interactions.
    'POST /marketplace/commander' => ['MarketplaceController', 'orderProduct'],
    'POST /produit/commander' => ['MarketplaceController', 'orderProduct'],
    'POST /marketplace/commentaire/ajouter' => ['MarketplaceController', 'addComment'],
    'POST /produit/commentaire/ajouter' => ['MarketplaceController', 'addComment'],
    'POST /marketplace/offre/soumettre' => ['MarketplaceController', 'submitOffer'],
    'POST /marketplace/offre/annuler' => ['MarketplaceController', 'cancelOffer'],
    'POST /marketplace/enchere/encherir' => ['MarketplaceController', 'placeBid'],
    'POST /marketplace/avis/ajouter' => ['MarketplaceController', 'submitReview'],
    'POST /marketplace/favoris/toggle' => ['MarketplaceApiController', 'toggleFavorite'],
    'POST /marketplace/notifications/lire' => ['MarketplaceController', 'markNotificationsRead'],
];
