<?php
declare(strict_types=1);

abstract class GeneralController
{
    /* =====================================================
       RENDU DES VUES
    ===================================================== */

    protected function render(
        string $view,
        array $data = [],
        string $area = 'front'
    ): void {
        if (!in_array($area, ['front', 'private'], true)) {
            throw new InvalidArgumentException('Zone de rendu inconnue.');
        }

        $currentUser = self::authUser();

        $data += [
            'currentUser' => $currentUser,
            'isAuthenticated' => $currentUser !== null,
            'csrfToken' => self::csrfToken(),
        ];

        extract($data, EXTR_SKIP);

        $viewsRoot = dirname(__DIR__) . '/Views';
        $viewsDirectory = $viewsRoot . '/' . $area;
        $viewFile = $viewsDirectory . '/' . $view . '.php';

        if (!is_file($viewFile)) {
            throw new RuntimeException('Vue introuvable : ' . $view);
        }

        $flashes = self::pullFlash();

        ob_start();
        require $viewFile;
        $content = (string) ob_get_clean();

        // Le Back Office partage le layout et les partials racine,
        // conformément à l'organisation du template d'intégration.
        $layoutFile = $area === 'private'
            ? $viewsRoot . '/layout.php'
            : $viewsDirectory . '/layout.php';

        require $layoutFile;
    }

    /* =====================================================
       AUTHENTIFICATION
    ===================================================== */

    public static function authUser(): ?array
    {
        return isset($_SESSION['user']) && is_array($_SESSION['user'])
            ? $_SESSION['user']
            : null;
    }

    public static function requireUser(): array
    {
        $user = self::authUser();

        if ($user === null) {
            self::flash(
                'error',
                'Connectez-vous pour accÃ©der Ã  votre espace.'
            );
            redirect('/connexion');
        }

        return $user;
    }

    public static function requireRole(array $roles): array
    {
        $user = self::requireUser();

        if (!in_array($user['nom_role'] ?? '', $roles, true)) {
            http_response_code(403);
            exit('AccÃ¨s interdit : vous ne disposez pas des droits nÃ©cessaires.');
        }

        return $user;
    }

    public static function storePassword(string $plainTextPassword): string
    {
        if (config('password_storage', 'hash') === 'plaintext') {
            return $plainTextPassword;
        }

        return password_hash($plainTextPassword, PASSWORD_DEFAULT);
    }

    public static function verifyPassword(
        string $plainTextPassword,
        string $storedPassword
    ): bool {
        if (password_verify($plainTextPassword, $storedPassword)) {
            return true;
        }

        return config('password_storage', 'hash') === 'plaintext'
            && hash_equals($storedPassword, $plainTextPassword);
    }

    public static function csrf(): void
    {
        $token = $_POST['csrf'] ?? null;

        if (!self::checkCsrf(is_string($token) ? $token : null)) {
            http_response_code(419);
            exit('Votre session a expirÃ©. Rechargez la page puis rÃ©essayez.');
        }
    }

    /* =====================================================
       SESSIONS ET PROTECTION CSRF
    ===================================================== */

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.use_strict_mode', '1');

            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'httponly' => true,
                'samesite' => 'Lax',
                'secure' => isset($_SERVER['HTTPS'])
                    && strtolower((string) $_SERVER['HTTPS']) !== 'off'
                    && $_SERVER['HTTPS'] !== '',
            ]);

            session_start();
        }
    }

    public static function csrfToken(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf'];
    }

    public static function checkCsrf(?string $token): bool
    {
        return is_string($token)
            && $token !== ''
            && isset($_SESSION['csrf'])
            && hash_equals($_SESSION['csrf'], $token);
    }

    public static function flash(string $type, string $message): void
    {
        $_SESSION['flash'][] = [
            'type' => $type,
            'message' => $message,
        ];
    }

    public static function pullFlash(): array
    {
        $messages = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);

        return $messages;
    }

    public static function destroySession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];

            $params = session_get_cookie_params();

            if (ini_get('session.use_cookies')) {
                setcookie(session_name(), '', [
                    'expires' => time() - 42000,
                    'path' => $params['path'],
                    'domain' => $params['domain'],
                    'secure' => $params['secure'],
                    'httponly' => $params['httponly'],
                    'samesite' => $params['samesite'] ?? 'Lax',
                ]);
            }

            session_destroy();
        }

        self::startSession();
    }

    /* =====================================================
       CONNEXION Ã€ LA BASE DE DONNÃ‰ES
    ===================================================== */

    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo === null) {
            $db = config('db', []);

            $host = $db['host'] ?? 'localhost';
            $name = $db['name'] ?? '';
            $charset = $db['charset'] ?? 'utf8mb4';

            $dsn = "mysql:host={$host};dbname={$name};charset={$charset}";

            self::$pdo = new PDO(
                $dsn,
                (string) ($db['user'] ?? ''),
                (string) ($db['pass'] ?? ''),
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        }

        return self::$pdo;
    }

    /**
     * Définitions des modules de la plateforme.
     */
    public static function moduleDefinitions(): array
    {
        return [
            'parcelles' => [
                'name' => 'Parcelles & cultures',
                'icon' => '▦',
                'description' => 'Une vision claire de vos terres, de vos sols et de vos cultures.',
                'roles' => ['agriculteur', 'conseiller', 'administrateur'],
            ],
            'irrigation' => [
                'name' => 'Irrigation',
                'icon' => '◉',
                'description' => 'Suivez les apports en eau et les opérations d’irrigation.',
                'roles' => ['agriculteur', 'conseiller', 'administrateur'],
            ],
            'equipements' => [
                'name' => 'Équipements & maintenances',
                'icon' => '⚙',
                'description' => 'Suivez votre matériel agricole et son historique de maintenance.',
                'roles' => ['agriculteur', 'administrateur'],
            ],
            'dechets' => [
                'name' => 'Déchets agricoles',
                'icon' => '♧',
                'description' => 'Donnez une seconde vie aux ressources de votre exploitation.',
                'roles' => ['agriculteur', 'administrateur'],
            ],
            'conseils' => [
                'name' => 'Conseils & alertes',
                'icon' => '☀',
                'description' => 'Retrouvez les publications et alertes de vos conseillers.',
                'roles' => ['agriculteur', 'conseiller', 'administrateur'],
            ],
            'utilisateurs' => [
                'name' => 'Utilisateurs',
                'icon' => '♙',
                'description' => 'Centralisez les comptes et consultez les rôles de la plateforme.',
                'roles' => ['administrateur'],
            ],
        ];
    }

    /**
     * Retourne les modules accessibles selon le rôle.
     */
    public static function availableModules(array $user): array
    {
        $role = $user['nom_role'] ?? '';

        return array_filter(
            self::moduleDefinitions(),
            static fn(array $module): bool =>
                in_array($role, $module['roles'], true)
        );
    }

    /**
     * Modules affichés sur les pages publiques.
     */
    public static function publicModuleDefinitions(): array
    {
        $modules = array_filter(
            self::moduleDefinitions(),
            static fn(array $module): bool =>
                !in_array('administrateur', $module['roles'], true)
                || count($module['roles']) > 1
        );

        $modules['marketplace'] = [
            'name' => 'Marketplace agricole',
            'icon' => '▣',
            'description' => 'Achetez et vendez des produits agricoles en circuit court.',
        ];

        return $modules;
    }

}
