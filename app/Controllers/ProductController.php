<?php

require_once __DIR__ . '/impl/ProductControllerImpl.php';

class ProductController
{
    public function afficherProduits(?string $category = null, ?string $search = null, ?array $user = null): array
    {
        return product_controller_afficher_produits($category, $search, $user);
    }

    public function recupererProduit(int $id): ?Product
    {
        return product_controller_recuperer_produit($id);
    }

    public function ajouterProduit(Product $p): int
    {
        return product_controller_ajouter_produit($p);
    }

    public function modifierProduit(Product $p, int $userId, string $role): bool
    {
        return product_controller_modifier_produit($p, $userId, $role);
    }

    public function supprimerProduit(int $id, int $userId, string $role): bool
    {
        return product_controller_supprimer_produit($id, $userId, $role);
    }

    public function dupliquerProduit(int $id, int $userId, string $role): ?int
    {
        return product_controller_dupliquer_produit($id, $userId, $role);
    }

    public function changerStatut(int $id, string $status, int $userId, string $role): bool
    {
        return product_controller_changer_statut($id, $status, $userId, $role);
    }

    public function recupererPublic(int $limit = 8): array
    {
        return product_controller_recuperer_public($limit);
    }
}

class_alias('ProductController', 'ProduitC');
