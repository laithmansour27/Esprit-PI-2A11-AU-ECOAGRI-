<?php

require_once __DIR__ . '/impl/ModuleImpl.php';

class Module
{
    public static function definitions(): array
    {
        return module_definitions();
    }

    public static function available(array $user): array
    {
        return module_available($user);
    }

    public static function counts(array $user): array
    {
        return module_counts($user);
    }

    public static function rows(string $key, array $user): array
    {
        return module_rows($key, $user);
    }

    public static function publicAdvices(int $limit = 12): array
    {
        return module_public_advices($limit);
    }
}
