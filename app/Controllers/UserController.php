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
            redirect('/espace/dashboard');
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
                        password_verify(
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
                        redirect('/espace/dashboard');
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
            'error' => $error
        ]);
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
            $email = trim((string) ($_POST['email'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');

            if (
                strlen($name) < 2 ||
                strlen($name) > 100 ||
                strlen($email) > 150 ||
                !filter_var($email, FILTER_VALIDATE_EMAIL) ||
                strlen($password) < 8 ||
                strlen($password) > 72
            ) {
                $error = 'Indiquez un nom valide, un e-mail et un mot de passe de 8 Ã  72 caractÃ¨res.';
            } else {
                try {
                    $this->registerUser($name, $email, $password);

                    GeneralController::flash('success', 'Compte crÃ©Ã©. Vous pouvez maintenant vous connecter.');
                    redirect('/connexion');
                } catch (PDOException $exception) {
                    error_log($exception->getMessage());
                    $error = 'Impossible de crÃ©er le compte. VÃ©rifiez les informations saisies.';
                } catch (RuntimeException $exception) {
                    $error = 'Importez le schÃ©ma de la base avant de crÃ©er un compte.';
                }
            }
        }

        $this->render('auth/form', [
            'title' => 'Inscription',
            'currentPage' => 'inscription',
            'register' => true,
            'error' => $error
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
            $error = null;
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $users = [];
            $error = 'Impossible de charger les utilisateurs.';
        }

        $modules = GeneralController::availableModules($user);

        $this->render(
            'users/index',
            compact('user', 'users', 'modules', 'error') + [
                'title' => 'Gestion des utilisateurs',
                'currentPage' => 'utilisateurs'
            ],
            'private'
        );
    }

    public function create(): void
    {
        $user = $this->admin();

        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $this->form($user, null);
            return;
        }

        GeneralController::csrf();

        $name = trim((string) ($_POST['nom'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $telephone = trim((string) ($_POST['telephone'] ?? ''));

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
            !$roleId
        ) {
            GeneralController::flash('error', 'VÃ©rifiez les informations saisies.');
            redirect('/admin/utilisateurs/ajouter');
        }

        try {
            $this->createByAdmin(
                $name,
                $email,
                $password,
                $telephone,
                (int) $roleId
            );

            GeneralController::flash('success', 'Utilisateur ajoutÃ© avec succÃ¨s.');
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            GeneralController::flash('error', 'Impossible de crÃ©er cet utilisateur. VÃ©rifiez notamment son adresse e-mail.');
        } catch (RuntimeException $exception) {
            GeneralController::flash('error', $exception->getMessage());
        }

        redirect('/admin/utilisateurs');
    }

    public function edit(): void
    {
        $user = $this->admin();

        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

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
            $this->form($user, $target);
            return;
        }

        GeneralController::csrf();

        $name = trim((string) ($_POST['nom'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $telephone = trim((string) ($_POST['telephone'] ?? ''));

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
            !$roleId
        ) {
            GeneralController::flash('error', 'VÃ©rifiez les informations saisies.');
            redirect('/admin/utilisateurs/modifier', ['id' => (int) $id]);
        }

        if (
            (int) $id === (int) $user['id_user'] &&
            (int) $roleId !== (int) $user['id_role']
        ) {
            GeneralController::flash('error', 'Vous ne pouvez pas modifier votre propre rÃ´le.');
            redirect('/admin/utilisateurs');
        }

        try {
            $this->updateByAdmin(
                (int) $id,
                $name,
                $email,
                $telephone,
                (int) $roleId,
                $password
            );

            GeneralController::flash('success', 'Utilisateur modifiÃ© avec succÃ¨s.');
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            GeneralController::flash('error', 'Modification impossible. VÃ©rifiez notamment que cet e-mail nâ€™est pas dÃ©jÃ  utilisÃ©.');
        } catch (RuntimeException $exception) {
            GeneralController::flash('error', $exception->getMessage());
        }

        redirect('/admin/utilisateurs');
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

    private function form(array $user, ?array $target): void
    {
        $roles = $this->allRoles();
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
            compact('user', 'target', 'roles', 'isEdit', 'action') + [
                'title' => $title,
                'currentPage' => 'utilisateurs'
            ],
            'private'
        );
    }

    /* =====================================================
       ACCÃˆS AUX DONNÃ‰ES â€” SQL
    ===================================================== */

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
        string $password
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
                 (nom, email, mot_de_passe, id_role)
                 VALUES (?, ?, ?, ?)'
            );

            $stmt->execute([
                $name,
                $email,
                password_hash($password, PASSWORD_DEFAULT),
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
                 (nom, email, mot_de_passe, telephone, id_role)
                 VALUES (?, ?, ?, ?, ?)'
            );

            $stmt->execute([
                $name,
                $email,
                password_hash($password, PASSWORD_DEFAULT),
                $telephone ?: null,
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
                     SET nom = ?, email = ?, telephone = ?,
                         id_role = ?, mot_de_passe = ?
                     WHERE id_user = ?'
                );

                $stmt->execute([
                    $name,
                    $email,
                    $telephone ?: null,
                    $roleId,
                    password_hash($password, PASSWORD_DEFAULT),
                    $id
                ]);
            } else {
                $stmt = $pdo->prepare(
                    'UPDATE utilisateurs
                     SET nom = ?, email = ?, telephone = ?, id_role = ?
                     WHERE id_user = ?'
                );

                $stmt->execute([
                    $name,
                    $email,
                    $telephone ?: null,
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
