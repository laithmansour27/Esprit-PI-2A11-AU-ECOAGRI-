<?php
declare(strict_types=1);

class UserController extends GeneralController
{
    /* =====================================================
       AUTHENTIFICATION
    ===================================================== */

    public function login(): void
    {
        if (GeneralController::authUser()) {
            $this->redirectAfterLogin();
        }

        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            GeneralController::csrf();

            if (($_SESSION['login_blocked_until'] ?? 0) > time()) {
                $error = 'Trop de tentatives. RÃ©essayez dans quelques minutes.';
            } else {
                try {
                    $user = $this->findByEmail(
                        trim((string) ($_POST['email'] ?? ''))
                    );

                    if (
                        $user &&
                        GeneralController::verifyPassword(
                            (string) ($_POST['password'] ?? ''),
                            $user['mot_de_passe']
                        )
                    ) {
                        session_regenerate_id(true);

                        unset(
                            $user['mot_de_passe'],
                            $_SESSION['login_attempts'],
                            $_SESSION['login_blocked_until']
                        );

                        $_SESSION['user'] = $user;
                        $this->redirectAfterLogin();
                    }

                    $_SESSION['login_attempts'] =
                        ($_SESSION['login_attempts'] ?? 0) + 1;

                    if ($_SESSION['login_attempts'] >= 5) {
                        $_SESSION['login_blocked_until'] = time() + 300;
                        $_SESSION['login_attempts'] = 0;
                    }

                    $error = 'Adresse e-mail ou mot de passe incorrect.';
                } catch (PDOException $exception) {
                    error_log($exception->getMessage());
                    $error = 'Connexion aux donnÃ©es indisponible. VÃ©rifiez la configuration MySQL.';
                }
            }
        }

        $this->render('auth/form', [
            'title' => 'Connexion',
            'currentPage' => 'connexion',
            'register' => false,
            'error' => $error,
            'extraCss' => ['css/auth.css'],
        ]);
    }

    private function redirectAfterLogin(): void
    {
        $destination = sanitize_internal_redirect(
            $_SESSION['marketplace_return_after_login'] ?? null,
            '/espace/dashboard'
        );
        unset($_SESSION['marketplace_return_after_login']);
        redirect($destination);
    }

    public function register(): void
    {
        if (GeneralController::authUser()) {
            redirect('/espace/dashboard');
        }

        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            GeneralController::csrf();

            $name = trim((string) ($_POST['nom'] ?? ''));
            $email = strtolower(trim((string) ($_POST['email'] ?? '')));
            $telephone = trim((string) ($_POST['telephone'] ?? ''));
            $governorate = trim((string) ($_POST['gouvernorat'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');
            $confirmation = (string) ($_POST['password_confirmation'] ?? '');

            if (
                strlen($name) < 2 ||
                strlen($name) > 100 ||
                strlen($email) > 150 ||
                !filter_var($email, FILTER_VALIDATE_EMAIL) ||
                !preg_match('/^(\+216)?[0-9]{8}$/', $telephone) ||
                !in_array($governorate, self::governorates(), true)
            ) {
                $error = 'Vérifiez votre nom, votre e-mail, votre téléphone et votre gouvernorat.';
            } elseif (
                strlen($password) < 8 ||
                strlen($password) > 72
            ) {
                $error = 'Le mot de passe doit contenir entre 8 et 72 caractères.';
            } elseif (!hash_equals($password, $confirmation)) {
                $error = 'Les deux mots de passe ne correspondent pas.';
            } else {
                try {
                    $this->registerUser(
                        $name,
                        $email,
                        $password,
                        $telephone,
                        $governorate
                    );

                    GeneralController::flash('success', 'Compte créé. Vous pouvez maintenant vous connecter.');
                    redirect('/connexion');
                } catch (PDOException $exception) {
                    error_log($exception->getMessage());
                    $driverCode = isset($exception->errorInfo[1])
                        ? (int) $exception->errorInfo[1]
                        : 0;

                    if ($driverCode === 1062) {
                        $error = 'Cette adresse e-mail est déjà associée à un compte.';
                    } elseif (in_array($driverCode, [1054, 1146], true)) {
                        $error = 'La base n’est pas initialisée. Importez database/schema.sql puis exécutez php database/migrate.php.';
                    } else {
                        $error = 'Impossible de créer le compte pour le moment. Réessayez plus tard.';
                    }
                } catch (RuntimeException $exception) {
                    $error = 'Vérifiez que le schéma de la base est initialisé et que le rôle agriculteur existe.';
                }
            }
        }

        $this->render('auth/form', [
            'title' => 'Inscription',
            'currentPage' => 'inscription',
            'register' => true,
            'error' => $error,
            'governorates' => self::governorates(),
            'extraCss' => ['css/auth.css'],
            'extraJs' => ['js/registration.js'],
        ]);
    }

    public function logout(): void
    {
        GeneralController::csrf();
        GeneralController::destroySession();
        GeneralController::flash('success', 'Vous Ãªtes dÃ©connectÃ© avec succÃ¨s.');
        redirect('/');
    }

    /* =====================================================
       ADMINISTRATION
    ===================================================== */

    private function admin(): array
    {
        return GeneralController::requireRole(['administrateur']);
    }

    public function index(): void
    {
        $user = $this->admin();

        try {
            $users = $this->allForAdmin();
            $roles = $this->allRoles();
            $error = null;
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $users = [];
            $roles = [];
            $error = 'Impossible de charger les utilisateurs.';
        }

        $governorates = self::governorates();
        $autoOpenModal = ($_GET['modal'] ?? '') === 'add' ? 'add' : '';
        $autoEditId = filter_var($_GET['edit_id'] ?? null, FILTER_VALIDATE_INT) ?: null;
        $oldForm = $_SESSION['admin_user_form_old'] ?? null;
        unset($_SESSION['admin_user_form_old']);

        if (is_array($oldForm)) {
            $autoOpenModal = ($oldForm['type'] ?? '') === 'add' ? 'add' : 'edit';
            $autoEditId = ($oldForm['type'] ?? '') === 'edit'
                ? (int) ($oldForm['id_user'] ?? 0)
                : null;
        }

        $oldUserValues = is_array($oldForm['values'] ?? null)
            ? $oldForm['values']
            : [];
        $modules = GeneralController::availableModules($user);

        $this->render(
            'users/index',
            compact(
                'user',
                'users',
                'roles',
                'governorates',
                'modules',
                'error',
                'autoOpenModal',
                'autoEditId',
                'oldUserValues'
            ) + [
                'title' => 'Gestion des utilisateurs',
                'currentPage' => 'utilisateurs',
                'extraCss' => ['css/admin-users-redesign.css'],
                'extraJs' => ['js/admin-users-redesign.js'],
            ],
            'private'
        );
    }

    public function create(): void
    {
        $user = $this->admin();

        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            redirect('/admin/utilisateurs', ['modal' => 'add']);
        }

        GeneralController::csrf();

        $name = trim((string) ($_POST['nom'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $telephone = trim((string) ($_POST['telephone'] ?? ''));
        $governorate = trim((string) ($_POST['gouvernorat'] ?? ''));

        $roleId = filter_var(
            $_POST['id_role'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (
            strlen($name) < 2 ||
            strlen($name) > 100 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            strlen($email) > 150 ||
            strlen($password) < 8 ||
            strlen($password) > 72 ||
            ($telephone !== '' && !preg_match('/^(\+216)?[0-9]{8}$/', $telephone)) ||
            strlen($governorate) > 80 ||
            !$roleId
        ) {
            $this->rememberAdminUserForm('add', [
                'nom' => $name,
                'email' => $email,
                'telephone' => $telephone,
                'gouvernorat' => $governorate,
                'id_role' => (string) ($roleId ?: ''),
            ]);
            GeneralController::flash('error', 'Vérifiez les informations saisies.');
            redirect('/admin/utilisateurs', ['modal' => 'add']);
        }

        try {
            $this->createByAdmin(
                $name,
                $email,
                $password,
                $telephone,
                $governorate,
                (int) $roleId
            );

            GeneralController::flash('success', 'Utilisateur ajoutÃ© avec succÃ¨s.');
            redirect('/admin/utilisateurs');
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $this->rememberAdminUserForm('add', [
                'nom' => $name,
                'email' => $email,
                'telephone' => $telephone,
                'gouvernorat' => $governorate,
                'id_role' => (string) $roleId,
            ]);
            GeneralController::flash('error', 'Impossible de crÃ©er cet utilisateur. VÃ©rifiez notamment son adresse e-mail.');
        } catch (RuntimeException $exception) {
            $this->rememberAdminUserForm('add', [
                'nom' => $name,
                'email' => $email,
                'telephone' => $telephone,
                'gouvernorat' => $governorate,
                'id_role' => (string) $roleId,
            ]);
            GeneralController::flash('error', $exception->getMessage());
        }

        redirect('/admin/utilisateurs', ['modal' => 'add']);
    }

    public function edit(): void
    {
        $user = $this->admin();

        $id = filter_var(
            $_GET['id'] ?? $_POST['id_user'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$id) {
            GeneralController::flash('error', 'Identifiant invalide.');
            redirect('/admin/utilisateurs');
        }

        $target = $this->findById((int) $id);

        if (!$target) {
            GeneralController::flash('error', 'Utilisateur introuvable.');
            redirect('/admin/utilisateurs');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            redirect('/admin/utilisateurs', ['edit_id' => (int) $id]);
        }

        GeneralController::csrf();

        $name = trim((string) ($_POST['nom'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $telephone = trim((string) ($_POST['telephone'] ?? ''));
        $governorate = trim((string) ($_POST['gouvernorat'] ?? ''));

        $roleId = filter_var(
            $_POST['id_role'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (
            strlen($name) < 2 ||
            strlen($name) > 100 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            strlen($email) > 150 ||
            strlen($password) > 72 ||
            ($password !== '' && strlen($password) < 8) ||
            ($telephone !== '' && !preg_match('/^(\+216)?[0-9]{8}$/', $telephone)) ||
            strlen($governorate) > 80 ||
            !$roleId
        ) {
            $this->rememberAdminUserForm('edit', [
                'nom' => $name,
                'email' => $email,
                'telephone' => $telephone,
                'gouvernorat' => $governorate,
                'id_role' => (string) ($roleId ?: ''),
            ], (int) $id);
            GeneralController::flash('error', 'Vérifiez les informations saisies.');
            redirect('/admin/utilisateurs', ['edit_id' => (int) $id]);
        }

        if (
            (int) $id === (int) $user['id_user'] &&
            (int) $roleId !== (int) $user['id_role']
        ) {
            $this->rememberAdminUserForm('edit', [
                'nom' => $name,
                'email' => $email,
                'telephone' => $telephone,
                'gouvernorat' => $governorate,
                'id_role' => (string) $roleId,
            ], (int) $id);
            GeneralController::flash('error', 'Vous ne pouvez pas modifier votre propre rôle.');
            redirect('/admin/utilisateurs', ['edit_id' => (int) $id]);
        }

        try {
            $this->updateByAdmin(
                (int) $id,
                $name,
                $email,
                $telephone,
                $governorate,
                (int) $roleId,
                $password
            );

            GeneralController::flash('success', 'Utilisateur modifiÃ© avec succÃ¨s.');
            redirect('/admin/utilisateurs');
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $this->rememberAdminUserForm('edit', [
                'nom' => $name,
                'email' => $email,
                'telephone' => $telephone,
                'gouvernorat' => $governorate,
                'id_role' => (string) $roleId,
            ], (int) $id);
            GeneralController::flash('error', 'Modification impossible. VÃ©rifiez notamment que cet e-mail nâ€™est pas dÃ©jÃ  utilisÃ©.');
        } catch (RuntimeException $exception) {
            $this->rememberAdminUserForm('edit', [
                'nom' => $name,
                'email' => $email,
                'telephone' => $telephone,
                'gouvernorat' => $governorate,
                'id_role' => (string) $roleId,
            ], (int) $id);
            GeneralController::flash('error', $exception->getMessage());
        }

        redirect('/admin/utilisateurs', ['edit_id' => (int) $id]);
    }

    public function delete(): void
    {
        $user = $this->admin();
        GeneralController::csrf();

        $id = filter_var(
            $_POST['id_user'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$id) {
            GeneralController::flash('error', 'Identifiant invalide.');
            redirect('/admin/utilisateurs');
        }

        if ((int) $id === (int) $user['id_user']) {
            GeneralController::flash('error', 'Vous ne pouvez pas supprimer votre propre compte.');
            redirect('/admin/utilisateurs');
        }

        try {
            $this->deleteByAdmin((int) $id);
            GeneralController::flash('success', 'Utilisateur supprimÃ©.');
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            GeneralController::flash('error', 'Suppression impossible : cet utilisateur possÃ¨de peut-Ãªtre des donnÃ©es associÃ©es.');
        } catch (RuntimeException $exception) {
            GeneralController::flash('error', $exception->getMessage());
        }

        redirect('/admin/utilisateurs');
    }

    private function rememberAdminUserForm(string $type, array $values, ?int $userId = null): void
    {
        unset($values['password']);
        $_SESSION['admin_user_form_old'] = [
            'type' => $type,
            'id_user' => $userId,
            'values' => $values,
        ];
    }

    private function form(array $user, ?array $target): void
    {
        $roles = $this->allRoles();
        $governorates = self::governorates();
        $isEdit = $target !== null;

        $action = $isEdit
            ? route_url('/admin/utilisateurs/modifier', [
                'id' => (int) $target['id_user']
            ])
            : url('/admin/utilisateurs/ajouter');

        $title = $isEdit
            ? 'Modifier un utilisateur'
            : 'Ajouter un utilisateur';

        $this->render(
            'users/form',
            compact('user', 'target', 'roles', 'governorates', 'isEdit', 'action') + [
                'title' => $title,
                'currentPage' => 'utilisateurs'
            ],
            'private'
        );
    }

    /* =====================================================
       ACCÃˆS AUX DONNÃ‰ES â€” SQL
    ===================================================== */

    private static function governorates(): array
    {
        return [
            'Tunis', 'Ariana', 'Ben Arous', 'Manouba', 'Nabeul', 'Bizerte',
            'Béja', 'Jendouba', 'Kef', 'Siliana', 'Sousse', 'Monastir',
            'Mahdia', 'Sfax', 'Kairouan', 'Kasserine', 'Sidi Bouzid',
            'Gabès', 'Médenine', 'Tataouine', 'Gafsa', 'Tozeur', 'Kébili',
            'Autre',
        ];
    }

    private function findByEmail(string $email): ?array
    {
        $stmt = GeneralController::connection()->prepare(
            'SELECT u.*, r.nom_role
             FROM utilisateurs u
             INNER JOIN roles r ON r.id_role = u.id_role
             WHERE u.email = ?'
        );

        $stmt->execute([$email]);

        return $stmt->fetch() ?: null;
    }

    private function registerUser(
        string $name,
        string $email,
        string $password,
        string $telephone,
        string $governorate
    ): void {
        $pdo = GeneralController::connection();
        $pdo->beginTransaction();

        try {
            $role = $pdo->query(
                "SELECT id_role FROM roles WHERE nom_role = 'agriculteur'"
            )->fetchColumn();

            if (!$role) {
                throw new RuntimeException('RÃ´le agriculteur manquant.');
            }

            $stmt = $pdo->prepare(
                'INSERT INTO utilisateurs
                 (nom, email, mot_de_passe, telephone, gouvernorat, id_role)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );

            $stmt->execute([
                $name,
                $email,
                GeneralController::storePassword($password),
                $telephone,
                $governorate,
                $role
            ]);

            $id = $pdo->lastInsertId();

            $stmt = $pdo->prepare(
                'INSERT INTO agriculteurs (id_user) VALUES (?)'
            );

            $stmt->execute([$id]);

            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $exception;
        }
    }

    private function allForAdmin(): array
    {
        $sql = '
            SELECT
                u.id_user,
                u.nom,
                u.email,
                u.telephone,
                u.gouvernorat,
                u.id_role,
                r.nom_role,
                u.date_creation
            FROM utilisateurs u
            INNER JOIN roles r ON r.id_role = u.id_role
            ORDER BY u.id_user DESC
        ';

        return GeneralController::connection()->query($sql)->fetchAll();
    }

    private function findById(int $id): ?array
    {
        $stmt = GeneralController::connection()->prepare(
            'SELECT
                u.id_user,
                u.nom,
                u.email,
                u.telephone,
                u.gouvernorat,
                u.id_role,
                r.nom_role
             FROM utilisateurs u
             INNER JOIN roles r ON r.id_role = u.id_role
             WHERE u.id_user = ?'
        );

        $stmt->execute([$id]);

        return $stmt->fetch() ?: null;
    }

    private function allRoles(): array
    {
        return GeneralController::connection()->query(
            'SELECT id_role, nom_role
             FROM roles
             ORDER BY id_role'
        )->fetchAll();
    }

    private function createByAdmin(
        string $name,
        string $email,
        string $password,
        string $telephone,
        string $governorate,
        int $roleId
    ): void {
        $pdo = GeneralController::connection();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare(
                'SELECT nom_role FROM roles WHERE id_role = ?'
            );

            $stmt->execute([$roleId]);
            $roleName = $stmt->fetchColumn();

            if (!$roleName) {
                throw new RuntimeException('RÃ´le invalide.');
            }

            $stmt = $pdo->prepare(
                'INSERT INTO utilisateurs
                 (nom, email, mot_de_passe, telephone, gouvernorat, id_role)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );

            $stmt->execute([
                $name,
                $email,
                GeneralController::storePassword($password),
                $telephone ?: null,
                $governorate ?: null,
                $roleId
            ]);

            $id = $pdo->lastInsertId();

            if ($roleName === 'agriculteur') {
                $stmt = $pdo->prepare(
                    'INSERT INTO agriculteurs (id_user) VALUES (?)'
                );

                $stmt->execute([$id]);
            }

            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $exception;
        }
    }

    private function updateByAdmin(
        int $id,
        string $name,
        string $email,
        string $telephone,
        string $governorate,
        int $roleId,
        string $password = ''
    ): void {
        $pdo = GeneralController::connection();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare(
                'SELECT nom_role FROM roles WHERE id_role = ?'
            );

            $stmt->execute([$roleId]);
            $roleName = $stmt->fetchColumn();

            if (!$roleName) {
                throw new RuntimeException('RÃ´le invalide.');
            }

            if ($password !== '') {
                $stmt = $pdo->prepare(
                    'UPDATE utilisateurs
                     SET nom = ?, email = ?, telephone = ?, gouvernorat = ?,
                         id_role = ?, mot_de_passe = ?
                     WHERE id_user = ?'
                );

                $stmt->execute([
                    $name,
                    $email,
                    $telephone ?: null,
                    $governorate ?: null,
                    $roleId,
                    GeneralController::storePassword($password),
                    $id
                ]);
            } else {
                $stmt = $pdo->prepare(
                    'UPDATE utilisateurs
                     SET nom = ?, email = ?, telephone = ?, gouvernorat = ?, id_role = ?
                     WHERE id_user = ?'
                );

                $stmt->execute([
                    $name,
                    $email,
                    $telephone ?: null,
                    $governorate ?: null,
                    $roleId,
                    $id
                ]);
            }

            if ($roleName === 'agriculteur') {
                $stmt = $pdo->prepare(
                    'INSERT INTO agriculteurs (id_user)
                     VALUES (?)
                     ON DUPLICATE KEY UPDATE id_user = id_user'
                );

                $stmt->execute([$id]);
            }

            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $exception;
        }
    }

    private function deleteByAdmin(int $id): void
    {
        $pdo = GeneralController::connection();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare(
                'SELECT u.id_role, r.nom_role
                 FROM utilisateurs u
                 INNER JOIN roles r ON r.id_role = u.id_role
                 WHERE u.id_user = ?'
            );

            $stmt->execute([$id]);
            $target = $stmt->fetch();

            if (!$target) {
                throw new RuntimeException('Utilisateur introuvable.');
            }

            if ($target['nom_role'] === 'administrateur') {
                $count = $pdo->query(
                    "SELECT COUNT(*)
                     FROM utilisateurs u
                     INNER JOIN roles r ON r.id_role = u.id_role
                     WHERE r.nom_role = 'administrateur'"
                )->fetchColumn();

                if ((int) $count <= 1) {
                    throw new RuntimeException(
                        'Impossible de supprimer le dernier administrateur.'
                    );
                }
            }

            $stmt = $pdo->prepare(
                'DELETE FROM agriculteurs WHERE id_user = ?'
            );

            $stmt->execute([$id]);

            $stmt = $pdo->prepare(
                'DELETE FROM utilisateurs WHERE id_user = ?'
            );

            $stmt->execute([$id]);

            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $exception;
        }
    }
}
