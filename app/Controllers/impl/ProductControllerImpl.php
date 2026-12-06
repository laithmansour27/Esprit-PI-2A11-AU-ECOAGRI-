<?php

function product_controller_afficher_produits(?string $category = null, ?string $search = null, ?array $user = null): array
{
    return array_map(
        static fn(array $row): Product => product_row_to_entity($row, is_array($row['images'] ?? null) ? $row['images'] : []),
        Product::all($category, $search, $user)
    );
}

function product_controller_recuperer_produit(int $id): ?Product
{
    $row = Product::find($id);
    return $row ? product_row_to_entity($row, is_array($row['images'] ?? null) ? $row['images'] : []) : null;
}

function product_controller_ajouter_produit(Product $p): int
{
    return product_insert_entity($p);
}

function product_controller_modifier_produit(Product $p, int $userId, string $role): bool
{
    return product_update_entity($p, $userId, $role);
}

function product_controller_supprimer_produit(int $id, int $userId, string $role): bool
{
    return Product::delete($id, $userId, $role);
}

function product_controller_dupliquer_produit(int $id, int $userId, string $role): ?int
{
    return Product::duplicate($id, $userId, $role);
}

function product_controller_changer_statut(int $id, string $status, int $userId, string $role): bool
{
    return Product::updateStatus($id, $status, $userId, $role);
}

function product_controller_recuperer_public(int $limit = 8): array
{
    return array_map(
        static fn(array $row): Product => product_row_to_entity($row, is_array($row['images'] ?? null) ? $row['images'] : []),
        Product::allPublic($limit)
    );
}
