<?php

require_once __DIR__ . '/impl/CommentImpl.php';

class Comment
{
    public static function forProduct(int $id_produit): array
    {
        return comment_for_product($id_produit);
    }

    public static function allGrouped(): array
    {
        return comment_all_grouped();
    }

    public static function counts(): array
    {
        return comment_counts();
    }

    public static function create(array $data): int
    {
        return comment_create($data);
    }

    public static function delete(int $id_commentaire, int $id_user, string $role): bool
    {
        return comment_delete($id_commentaire, $id_user, $role);
    }
}
