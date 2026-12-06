<?php

require_once __DIR__ . '/impl/UserImpl.php';

class User
{
    public static function roles(): array
    {
        return user_roles();
    }

    public static function byEmail(string $email): ?array
    {
        return user_by_email($email);
    }

    public static function find(int $id): ?array
    {
        return user_find($id);
    }

    public static function emailExists(string $email, ?int $excludeUserId = null): bool
    {
        return user_email_exists($email, $excludeUserId);
    }

    public static function countByRole(string $role): int
    {
        return user_count_by_role($role);
    }

    public static function all(?string $search = null, ?string $role = null): array
    {
        return user_all($search, $role);
    }

    public static function validate(array $data, bool $isNew = true, ?int $userId = null): array
    {
        return user_validate($data, $isNew, $userId);
    }

    public static function passwordError(string $password): ?string
    {
        return user_password_error($password);
    }

    public static function create(array $data, ?string $photo = null): int
    {
        return user_create($data, $photo);
    }

    public static function update(int $id, array $data, ?int $currentUserId = null, ?string $photo = null): bool
    {
        return user_update($id, $data, $currentUserId, $photo);
    }

    public static function delete(int $id, int $currentUserId): bool
    {
        return user_delete($id, $currentUserId);
    }

    public static function updateProfile(int $id, array $data, ?string $photo = null): bool
    {
        return user_update_profile($id, $data, $photo);
    }
}
