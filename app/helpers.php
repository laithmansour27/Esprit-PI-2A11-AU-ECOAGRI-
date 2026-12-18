<?php
declare(strict_types=1);

function config(string $key, $default = null)
{
    return $GLOBALS['config'][$key] ?? $default;
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Retourne la racine web du projet, sans le segment /public. */
function base_path(): string
{
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $publicFrontController = '/public/index.php';

    if (str_ends_with($script, $publicFrontController)) {
        $base = substr($script, 0, -strlen($publicFrontController));
    } else {
        $base = dirname($script);
        if ($base === '.' || $base === DIRECTORY_SEPARATOR) {
            $base = '';
        }
    }

    return rtrim($base, '/');
}

/** Construit une URL de route lisible, par exemple /ecoagri/admin/utilisateurs. */
function url(string $path = '/'): string
{
    $route = '/' . ltrim($path, '/');
    return base_path() . ($route === '/' ? '/' : $route);
}

/** Ajoute des paramètres GET encodés à une URL de route. */
function route_url(string $path, array $parameters = []): string
{
    $target = url($path);
    if ($parameters !== []) {
        $target .= '?' . http_build_query($parameters, '', '&', PHP_QUERY_RFC3986);
    }
    return $target;
}

/** Les ressources statiques sont servies directement depuis public/assets. */
function asset(string $path): string
{
    return base_path() . '/public/assets/' . ltrim($path, '/');
}

function redirect(string $path, array $parameters = []): void
{
    header('Location: ' . route_url($path, $parameters));
    exit;
}
