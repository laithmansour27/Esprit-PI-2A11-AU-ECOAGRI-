<?php

function user_roles(): array
{
    return [
        'administrateur' => [
            'nom'         => 'administrateur',
            'label'       => 'Administrateur',
            'icon'        => '🛡️',
            'badge'       => 'badge-admin',
            'description' => 'Gestion globale, supervision des utilisateurs, validation et modération.',
        ],
        'agriculteur' => [
            'nom'         => 'agriculteur',
            'label'       => 'Agriculteur',
            'icon'        => '🌱',
            'badge'       => 'badge-farmer',
            'description' => 'Gère son exploitation, parcelles, irrigation, marketplace et déchets.',
        ],
        'conseiller' => [
            'nom'         => 'conseiller',
            'label'       => 'Conseiller Agricole',
            'icon'        => '🔍',
            'badge'       => 'badge-advisor',
            'description' => 'Analyse les données agronomiques, publie conseils et alertes régionales.',
        ],
        'acheteur' => [
            'nom'         => 'acheteur',
            'label'       => 'Acheteur / Client',
            'icon'        => '🛒',
            'badge'       => 'badge-buyer',
            'description' => 'Consulte la marketplace, contacte les agriculteurs et commande.',
        ],
    ];
}

function user_by_email(string $email): ?array
{
    try {
        $pdo = Database::connection();
        $query = $pdo->prepare('SELECT u.*, r.nom_role, r.description AS role_description FROM utilisateurs u JOIN roles r ON r.id_role = u.id_role WHERE u.email = ? LIMIT 1');
        $query->execute([$email]);
        $row = $query->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    } catch (PDOException $e) {
        error_log('User::byEmail error: ' . $e->getMessage());
        throw $e;
    }
}

function user_find(int $id): ?array
{
    try {
        $pdo = Database::connection();
        $query = $pdo->prepare(
            'SELECT u.*, r.nom_role, r.description AS role_description, e.nom AS nom_exploitation
             FROM utilisateurs u
             JOIN roles r ON r.id_role = u.id_role
             LEFT JOIN exploitations e ON e.id_agriculteur = u.id_user
             WHERE u.id_user = ?
             LIMIT 1'
        );
        $query->execute([$id]);
        $row = $query->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    } catch (PDOException $e) {
        error_log('User::find error: ' . $e->getMessage());
        throw $e;
    }
}

function user_email_exists(string $email, ?int $excludeUserId = null): bool
{
    try {
        $pdo = Database::connection();
        if ($excludeUserId) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM utilisateurs WHERE email = ? AND id_user != ?');
            $stmt->execute([$email, $excludeUserId]);
        } else {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM utilisateurs WHERE email = ?');
            $stmt->execute([$email]);
        }
        return ((int)$stmt->fetchColumn()) > 0;
    } catch (PDOException $e) {
        error_log('User::emailExists error: ' . $e->getMessage());
        throw $e;
    }
}

function user_count_by_role(string $role): int
{
    try {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM utilisateurs u JOIN roles r ON r.id_role = u.id_role WHERE r.nom_role = ?');
        $stmt->execute([$role]);
        return (int)$stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log('User::countByRole error: ' . $e->getMessage());
        throw $e;
    }
}

function user_all(?string $search = null, ?string $role = null): array
{
    try {
        $pdo = Database::connection();
        $sql = 'SELECT u.id_user, u.nom, u.email, u.telephone, u.photo, u.gouvernorat, u.est_verifie, u.id_role, u.date_creation, r.nom_role, r.description AS role_description
                FROM utilisateurs u
                JOIN roles r ON r.id_role = u.id_role';
        $where = [];
        $params = [];

        if (!empty($search)) {
            $where[] = '(u.nom LIKE ? OR u.email LIKE ? OR u.telephone LIKE ?)';
            $term = "%{$search}%";
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }
        if (!empty($role) && $role !== 'all') {
            $where[] = 'r.nom_role = ?';
            $params[] = $role;
        }
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY u.id_user DESC LIMIT 200';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('User::all error: ' . $e->getMessage());
        throw $e;
    }
}

function user_password_error(string $password): ?string
{
    if (strlen($password) < 8 || strlen($password) > 72) {
        return 'Le mot de passe doit comporter entre 8 et 72 caractères.';
    }
    if (!preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/[0-9]/', $password) || !preg_match('/[^a-zA-Z0-9]/', $password)) {
        return 'Le mot de passe doit contenir au moins une majuscule, une minuscule, un chiffre et un caractère spécial.';
    }
    return null;
}

function user_validate(array $data, bool $isNew = true, ?int $userId = null): array
{
    $errors = [];

    $nom = trim((string)($data['nom'] ?? ''));
    if (strlen($nom) < 2 || strlen($nom) > 100) {
        $errors[] = 'Le nom complet doit comporter entre 2 et 100 caractères.';
    }

    $email = trim((string)($data['email'] ?? ''));
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
        $errors[] = 'Veuillez fournir une adresse e-mail valide (maximum 150 caractères).';
    } elseif (user_email_exists($email, $userId)) {
        $errors[] = 'Cette adresse e-mail est déjà attribuée à un autre compte.';
    }

    $role = trim((string)($data['role'] ?? ''));
    if (empty($role) || !array_key_exists($role, user_roles())) {
        $errors[] = 'Veuillez sélectionner un rôle valide parmi la liste autorisée.';
    }

    $telephone = trim((string)($data['telephone'] ?? ''));
    if (strlen($telephone) > 30) {
        $errors[] = 'Le numéro de téléphone ne doit pas dépasser 30 caractères.';
    }

    $password = (string)($data['password'] ?? '');
    $passwordConfirm = (string)($data['password_confirmation'] ?? $data['confirm_password'] ?? '');
    if ($isNew || !empty($password)) {
        if ($pwdErr = user_password_error($password)) {
            $errors[] = $pwdErr;
        } elseif (!empty($passwordConfirm) && $password !== $passwordConfirm) {
            $errors[] = 'La confirmation du mot de passe ne correspond pas au mot de passe saisi.';
        }
    }

    return $errors;
}

function user_resolve_role_id(PDO $pdo, string $role): int
{
    $stmtRole = $pdo->prepare('SELECT id_role FROM roles WHERE nom_role = ? LIMIT 1');
    $stmtRole->execute([$role]);
    $roleId = $stmtRole->fetchColumn();
    if (!$roleId) {
        throw new RuntimeException("Le rôle « {$role} » est introuvable en base de données.");
    }
    return (int)$roleId;
}

function user_sync_agriculteur_record(PDO $pdo, int $userId, string $role): void
{
    if (in_array($role, ['agriculteur', 'acheteur', 'administrateur'], true)) {
        $pdo->prepare('INSERT IGNORE INTO agriculteurs (id_user) VALUES (?)')->execute([$userId]);
    }
}

function user_unlink_avatar(?string $photo): void
{
    if (!empty($photo)) {
        $avatarPath = dirname(__DIR__, 3) . '/public/uploads/avatars/' . basename($photo);
        if (is_file($avatarPath)) {
            @unlink($avatarPath);
        }
    }
}

function user_create(array $data, ?string $photo = null): int
{
    $errors = user_validate($data, true);
    if (!empty($errors)) {
        throw new InvalidArgumentException(implode(' ', $errors));
    }

    $nom = trim((string)$data['nom']);
    $email = trim((string)$data['email']);
    $password = (string)$data['password'];
    $role = trim((string)$data['role']);
    $telephone = !empty($data['telephone']) ? trim((string)$data['telephone']) : null;
    $photo = !empty($photo) ? trim($photo) : (!empty($data['photo']) ? trim((string)$data['photo']) : null);

    $pdo = Database::connection();
    $pdo->beginTransaction();
    try {
        $roleId = user_resolve_role_id($pdo, $role);

        $stmt = $pdo->prepare(
            'INSERT INTO utilisateurs (nom, email, mot_de_passe, id_role, date_creation, telephone, photo) VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$nom, $email, password_hash($password, PASSWORD_DEFAULT), $roleId, date('Y-m-d H:i:s'), $telephone, $photo]);
        $userId = (int)$pdo->lastInsertId();

        user_sync_agriculteur_record($pdo, $userId, $role);

        $pdo->commit();
        return $userId;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('User::create error: ' . $e->getMessage());
        throw $e;
    }
}

function user_update(int $id, array $data, ?int $currentUserId = null, ?string $photo = null): bool
{
    $errors = user_validate($data, false, $id);
    if (!empty($errors)) {
        throw new InvalidArgumentException(implode(' ', $errors));
    }

    $nom = trim((string)$data['nom']);
    $email = trim((string)$data['email']);
    $telephone = !empty($data['telephone']) ? trim((string)$data['telephone']) : null;
    $role = trim((string)($data['role'] ?? ''));
    $password = !empty($data['password']) ? (string)$data['password'] : null;

    $pdo = Database::connection();
    $currentUser = user_find($id);
    if (!$currentUser) {
        throw new RuntimeException("Utilisateur #{$id} introuvable.");
    }

    if ($currentUser['nom_role'] === 'administrateur' && $role !== '' && $role !== 'administrateur' && user_count_by_role('administrateur') <= 1) {
        throw new InvalidArgumentException('Impossible de modifier le rôle du seul administrateur de la plateforme.');
    }

    $pdo->beginTransaction();
    try {
        $roleId = (int)$currentUser['id_role'];
        if ($role !== '' && array_key_exists($role, user_roles())) {
            $roleId = user_resolve_role_id($pdo, $role);
        }

        $oldPhoto = $currentUser['photo'] ?? null;
        $activePhoto = $photo !== null ? ($photo === '' ? null : $photo) : $oldPhoto;

        if ($password !== null) {
            $stmt = $pdo->prepare('UPDATE utilisateurs SET nom = ?, email = ?, telephone = ?, photo = ?, id_role = ?, mot_de_passe = ? WHERE id_user = ?');
            $stmt->execute([$nom, $email, $telephone, $activePhoto, $roleId, password_hash($password, PASSWORD_DEFAULT), $id]);
        } else {
            $stmt = $pdo->prepare('UPDATE utilisateurs SET nom = ?, email = ?, telephone = ?, photo = ?, id_role = ? WHERE id_user = ?');
            $stmt->execute([$nom, $email, $telephone, $activePhoto, $roleId, $id]);
        }

        user_sync_agriculteur_record($pdo, $id, $role);

        $pdo->commit();

        if ($photo !== null && !empty($oldPhoto) && $oldPhoto !== $activePhoto) {
            user_unlink_avatar($oldPhoto);
        }

        if (isset($_SESSION['user']) && (int)($_SESSION['user']['id_user'] ?? 0) === $id) {
            $_SESSION['user']['nom'] = $nom;
            $_SESSION['user']['email'] = $email;
            $_SESSION['user']['telephone'] = $telephone;
            if ($role !== '' && array_key_exists($role, user_roles())) {
                $_SESSION['user']['id_role'] = $roleId;
                $_SESSION['user']['nom_role'] = $role;
            }
            if ($photo !== null) {
                $_SESSION['user']['photo'] = $activePhoto;
            }
        }

        return true;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('User::update error: ' . $e->getMessage());
        throw $e;
    }
}

function user_collect_uploaded_files(PDO $pdo, string $table, string $ownerCol, int $userId, string $subdir): array
{
    $allowlist = [
        'produits'  => ['col' => 'id_agriculteur', 'subdir' => 'products'],
        'parcelles' => ['col' => 'id_agriculteur', 'subdir' => 'parcelles'],
    ];
    if (!isset($allowlist[$table]) || $allowlist[$table]['col'] !== $ownerCol || $allowlist[$table]['subdir'] !== $subdir) {
        throw new InvalidArgumentException('Source de fichiers utilisateur non autorisée.');
    }

    $stmt = $pdo->prepare("SELECT image FROM {$table} WHERE {$ownerCol} = ? AND image IS NOT NULL AND image != ''");
    $stmt->execute([$userId]);

    $paths = [];
    $uploadDir = dirname(__DIR__, 3) . '/public/uploads/' . $subdir;
    while ($img = $stmt->fetchColumn()) {
        $paths[] = $uploadDir . '/' . basename((string)$img);
    }
    return $paths;
}

function user_delete(int $id, int $currentUserId): bool
{
    if ($id === $currentUserId) {
        throw new InvalidArgumentException('Vous ne pouvez pas supprimer votre propre compte administrateur.');
    }

    $pdo = Database::connection();
    $target = user_find($id);
    if (!$target) {
        throw new RuntimeException('Utilisateur introuvable.');
    }

    if ($target['nom_role'] === 'administrateur' && user_count_by_role('administrateur') <= 1) {
        throw new InvalidArgumentException('Action impossible : vous ne pouvez pas supprimer le seul administrateur de la plateforme.');
    }

    $filesToDelete = array_merge(
        user_collect_uploaded_files($pdo, 'produits', 'id_agriculteur', $id, 'products'),
        user_collect_uploaded_files($pdo, 'parcelles', 'id_agriculteur', $id, 'parcelles')
    );

    $pdo->beginTransaction();
    try {
        $pdo->prepare('DELETE FROM commentaires_produits WHERE id_user = ? OR id_produit IN (SELECT id_produit FROM produits WHERE id_agriculteur = ?)')->execute([$id, $id]);
        $pdo->prepare('DELETE FROM commandes_produits WHERE id_acheteur = ? OR id_vendeur = ? OR id_produit IN (SELECT id_produit FROM produits WHERE id_agriculteur = ?)')->execute([$id, $id, $id]);
        $pdo->prepare('DELETE FROM commandes WHERE id_acheteur = ? OR id_produit IN (SELECT id_produit FROM produits WHERE id_agriculteur = ?)')->execute([$id, $id]);
        $pdo->prepare('DELETE FROM produits WHERE id_agriculteur = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM publications WHERE id_auteur = ?')->execute([$id]);

        $pdo->prepare('DELETE FROM recoltes WHERE id_agriculteur = ? OR id_parcelle IN (SELECT id_parcelle FROM parcelles WHERE id_agriculteur = ?)')->execute([$id, $id]);
        $pdo->prepare('DELETE FROM taches_agricoles WHERE id_agriculteur = ? OR id_parcelle IN (SELECT id_parcelle FROM parcelles WHERE id_agriculteur = ?)')->execute([$id, $id]);
        $pdo->prepare('DELETE FROM depenses_agricoles WHERE id_agriculteur = ? OR id_parcelle IN (SELECT id_parcelle FROM parcelles WHERE id_agriculteur = ?)')->execute([$id, $id]);

        $pdo->prepare('DELETE FROM irrigations WHERE id_agriculteur = ? OR id_parcelle IN (SELECT id_parcelle FROM parcelles WHERE id_agriculteur = ? OR id_exploitation IN (SELECT id_exploitation FROM exploitations WHERE id_agriculteur = ?))')->execute([$id, $id, $id]);
        $pdo->prepare('DELETE FROM cultures WHERE id_parcelle IN (SELECT id_parcelle FROM parcelles WHERE id_agriculteur = ? OR id_exploitation IN (SELECT id_exploitation FROM exploitations WHERE id_agriculteur = ?))')->execute([$id, $id]);
        $pdo->prepare('DELETE FROM parcelles WHERE id_agriculteur = ? OR id_exploitation IN (SELECT id_exploitation FROM exploitations WHERE id_agriculteur = ?)')->execute([$id, $id]);

        $pdo->prepare('DELETE FROM offres WHERE id_acheteur = ? OR id_dechet IN (SELECT id_dechet FROM dechets WHERE id_agriculteur = ?)')->execute([$id, $id]);
        $pdo->prepare('DELETE FROM dechets WHERE id_agriculteur = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM maintenances WHERE id_equipement IN (SELECT id_equipement FROM equipements WHERE id_agriculteur = ?)')->execute([$id]);
        $pdo->prepare('DELETE FROM equipements WHERE id_agriculteur = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM adoptions_pratique WHERE id_exploitation IN (SELECT id_exploitation FROM exploitations WHERE id_agriculteur = ?)')->execute([$id]);
        $pdo->prepare('DELETE FROM utilisations_ressource WHERE id_exploitation IN (SELECT id_exploitation FROM exploitations WHERE id_agriculteur = ?)')->execute([$id]);
        $pdo->prepare('DELETE FROM exploitations WHERE id_agriculteur = ?')->execute([$id]);

        $pdo->prepare('DELETE FROM agriculteurs WHERE id_user = ?')->execute([$id]);
        $stmt = $pdo->prepare('DELETE FROM utilisateurs WHERE id_user = ?');
        $stmt->execute([$id]);

        $deleted = $stmt->rowCount() > 0;
        $pdo->commit();

        if ($deleted) {
            foreach ($filesToDelete as $path) {
                if (is_file($path)) {
                    @unlink($path);
                }
            }
            user_unlink_avatar($target['photo'] ?? null);
        }

        return $deleted;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('User::delete error: ' . $e->getMessage());
        throw $e;
    }
}

function user_update_profile(int $id, array $data, ?string $photo = null): bool
{
    $nom = trim((string)($data['nom'] ?? ''));
    $email = trim((string)($data['email'] ?? ''));
    $telephone = trim((string)($data['telephone'] ?? ''));
    $currentPassword = (string)($data['current_password'] ?? '');
    $newPassword = (string)($data['new_password'] ?? '');
    $confirmPassword = (string)($data['confirm_password'] ?? $data['password_confirmation'] ?? '');

    $errors = [];
    if (strlen($nom) < 2 || strlen($nom) > 100) {
        $errors[] = 'Le nom complet doit comporter entre 2 et 100 caractères.';
    }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
        $errors[] = "L'adresse email est invalide.";
    } elseif (user_email_exists($email, $id)) {
        $errors[] = 'Cette adresse email est déjà utilisée par un autre compte.';
    }
    if (strlen($telephone) > 30) {
        $errors[] = 'Le numéro de téléphone ne doit pas dépasser 30 caractères.';
    }

    $user = user_find($id);
    if (!$user) {
        throw new RuntimeException('Utilisateur introuvable.');
    }

    $updatePassword = false;
    if ($newPassword !== '') {
        if ($currentPassword === '') {
            $errors[] = 'Veuillez saisir votre mot de passe actuel pour autoriser la modification.';
        } elseif (!empty($user['mot_de_passe']) && !password_verify($currentPassword, $user['mot_de_passe'])) {
            $errors[] = 'Le mot de passe actuel renseigné est incorrect.';
        }

        if ($pwdErr = user_password_error($newPassword)) {
            $errors[] = $pwdErr;
        } elseif ($newPassword !== $confirmPassword) {
            $errors[] = 'La confirmation du nouveau mot de passe ne correspond pas.';
        } else {
            $updatePassword = true;
        }
    }

    if (!empty($errors)) {
        throw new InvalidArgumentException(implode(' ', $errors));
    }

    $oldPhoto = $user['photo'] ?? null;
    $activePhoto = $photo !== null ? ($photo === '' ? null : $photo) : $oldPhoto;

    $gouvernorat = array_key_exists('gouvernorat', $data) ? trim((string)$data['gouvernorat']) : ($user['gouvernorat'] ?? null);
    $delegation = array_key_exists('delegation', $data) ? trim((string)$data['delegation']) : ($user['delegation'] ?? null);
    $descVendeur = array_key_exists('description_vendeur', $data) ? trim((string)$data['description_vendeur']) : ($user['description_vendeur'] ?? null);

    try {
        $pdo = Database::connection();
        if ($updatePassword) {
            $stmt = $pdo->prepare('UPDATE utilisateurs SET nom = ?, email = ?, telephone = ?, photo = ?, gouvernorat = ?, delegation = ?, description_vendeur = ?, mot_de_passe = ? WHERE id_user = ?');
            $stmt->execute([$nom, $email, $telephone ?: null, $activePhoto, $gouvernorat ?: null, $delegation ?: null, $descVendeur ?: null, password_hash($newPassword, PASSWORD_DEFAULT), $id]);
        } else {
            $stmt = $pdo->prepare('UPDATE utilisateurs SET nom = ?, email = ?, telephone = ?, photo = ?, gouvernorat = ?, delegation = ?, description_vendeur = ? WHERE id_user = ?');
            $stmt->execute([$nom, $email, $telephone ?: null, $activePhoto, $gouvernorat ?: null, $delegation ?: null, $descVendeur ?: null, $id]);
        }
    } catch (PDOException $e) {
        error_log('User::updateProfile error: ' . $e->getMessage());
        throw $e;
    }

    if ($photo !== null && !empty($oldPhoto) && $oldPhoto !== $activePhoto) {
        user_unlink_avatar($oldPhoto);
    }

    if (isset($_SESSION['user']) && (int)($_SESSION['user']['id_user'] ?? 0) === $id) {
        $_SESSION['user']['nom'] = $nom;
        $_SESSION['user']['email'] = $email;
        $_SESSION['user']['telephone'] = $telephone;
        $_SESSION['user']['gouvernorat'] = $gouvernorat ?: null;
        $_SESSION['user']['delegation'] = $delegation ?: null;
        $_SESSION['user']['description_vendeur'] = $descVendeur ?: null;
        if ($photo !== null) {
            $_SESSION['user']['photo'] = $activePhoto;
        }
    }

    return true;
}
