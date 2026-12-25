<?php
class Auth
{
    /** Retrieve the currently authenticated user, checking for session inactivity timeout. */
    public static function user(): ?array
    {
        self::checkInactivity();
        return $_SESSION['user'] ?? null;
    }

    /** Auto-expire session if the user has been inactive for more than $maxIdleSeconds (default: 2 hours). */
    public static function checkInactivity(int $maxIdleSeconds = 7200): void
    {
        if (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['user'])) {
            $last = $_SESSION['last_activity'] ?? null;
            if ($last && (time() - $last > $maxIdleSeconds)) {
                unset($_SESSION['user'], $_SESSION['last_activity']);
                if (!headers_sent()) {
                    session_regenerate_id(true);
                }
                Session::flash('error', 'Votre session a expiré après une période d’inactivité. Veuillez vous reconnecter.');
            } else {
                $_SESSION['last_activity'] = time();
            }
        }
    }

    /** Enforce that a user must be authenticated. */
    public static function requireUser(): array
    {
        if (!headers_sent()) {
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
            header('Expires: 0');
        }
        $user = self::user();
        if (!$user) {
            Session::flash('error', 'Connectez-vous pour accéder à votre espace.');
            redirect('/connexion');
        }
        return $user;
    }

    /** Enforce that the authenticated user possesses one of the required roles. */
    public static function requireRole(string|array $roles): array
    {
        $user = self::requireUser();
        $allowed = (array) $roles;
        if (!in_array($user['nom_role'] ?? '', $allowed, true)) {
            http_response_code(403);
            Session::flash('error', 'Accès refusé. Vous ne disposez pas des privilèges nécessaires pour accéder à cette section.');
            redirect('/marketplace');
        }
        return $user;
    }

    /** Check whether the logged-in user matches any of the given roles. */
    public static function hasRole(string|array $roles): bool
    {
        $user = self::user();
        if (!$user) {
            return false;
        }
        return in_array($user['nom_role'] ?? '', (array) $roles, true);
    }

    public static function isAdmin(string $role): bool
    {
        return $role === 'administrateur';
    }

    /** Enforce CSRF token presence and validity on sensitive POST requests. */
    public static function csrf(): void
    {
        $token = $_POST['csrf'] ?? null;
        if (!Session::checkCsrf(is_string($token) ? $token : null)) {
            http_response_code(419);
            exit('Votre session a expiré. Rechargez la page puis réessayez.');
        }
    }
}
