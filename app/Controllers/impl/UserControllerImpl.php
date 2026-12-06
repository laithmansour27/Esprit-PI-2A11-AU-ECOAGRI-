<?php

function user_controller_index(UserController $controller): void
{
    $user = Auth::requireRole('administrateur');
    $modules = Module::available($user);

    $search = isset($_GET['search']) ? trim((string)$_GET['search']) : null;
    $role = isset($_GET['role']) ? trim((string)$_GET['role']) : null;
    $rolesList = User::roles();

    $stats = [
        'total' => 0,
        'agriculteurs' => 0,
        'acheteurs' => 0,
        'conseillers' => 0,
        'administrateurs' => 0,
    ];

    try {
        $allUsers = User::all();
        $stats['total'] = count($allUsers);
        foreach ($allUsers as $u) {
            $r = $u['nom_role'] ?? '';
            if (isset($stats[$r . 's'])) {
                $stats[$r . 's']++;
            }
        }
        $users = ($search || ($role && $role !== 'all')) ? User::all($search, $role) : $allUsers;
    } catch (PDOException $e) {
        Session::flash('error', 'Impossible de charger la liste des utilisateurs depuis MySQL.');
        $users = [];
    }

    $controller->render('dashboard/users', [
        'title' => 'Gestion des utilisateurs',
        'currentPage' => 'utilisateurs',
        'user' => $user,
        'modules' => $modules,
        'users' => $users,
        'rolesList' => $rolesList,
        'stats' => $stats,
        'search' => $search,
        'selectedRole' => $role,
    ], 'back');
}

function user_controller_create(UserController $controller): void
{
    Auth::requireRole('administrateur');
    Auth::csrf();

    $nom = trim((string)($_POST['nom'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $telephone = trim((string)($_POST['telephone'] ?? ''));
    $role = trim((string)($_POST['role'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirmPassword = (string)($_POST['confirm_password'] ?? $_POST['password_confirmation'] ?? '');

    try {
        $avatarName = $controller->handleImageUpload('avatar', 'avatars', 'avatar');
        User::create([
            'nom' => $nom,
            'email' => $email,
            'telephone' => $telephone,
            'role' => $role,
            'password' => $password,
            'confirm_password' => $confirmPassword,
        ], $avatarName);
        Session::flash('success', "L'utilisateur « {$nom} » a été créé avec succès avec le rôle « {$role} ».");
    } catch (InvalidArgumentException $e) {
        Session::flash('error', $e->getMessage());
    } catch (Throwable $e) {
        Session::flash('error', 'Erreur lors de la création du compte. Vérifiez les informations saisies.');
    }

    redirect('/module?key=utilisateurs');
}

function user_controller_update(UserController $controller): void
{
    $admin = Auth::requireRole('administrateur');
    Auth::csrf();

    $id = (int)($_POST['id_user'] ?? 0);
    if ($id <= 0) {
        Session::flash('error', 'Identifiant utilisateur invalide.');
        redirect('/module?key=utilisateurs');
    }

    $nom = trim((string)($_POST['nom'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $telephone = trim((string)($_POST['telephone'] ?? ''));
    $role = trim((string)($_POST['role'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirmPassword = (string)($_POST['confirm_password'] ?? $_POST['password_confirmation'] ?? '');

    try {
        $avatarName = $controller->handleImageUpload('avatar', 'avatars', 'avatar');
        User::update($id, [
            'nom' => $nom,
            'email' => $email,
            'telephone' => $telephone,
            'role' => $role,
            'password' => $password,
            'confirm_password' => $confirmPassword,
        ], (int)$admin['id_user'], $avatarName);
        Session::flash('success', "Le compte de « {$nom} » a été mis à jour avec succès.");
    } catch (InvalidArgumentException|RuntimeException $e) {
        Session::flash('error', $e->getMessage());
    } catch (Throwable $e) {
        Session::flash('error', 'Erreur lors de la mise à jour de l’utilisateur.');
    }

    redirect('/module?key=utilisateurs');
}

function user_controller_delete(UserController $controller): void
{
    $admin = Auth::requireRole('administrateur');
    Auth::csrf();

    $id = (int)($_POST['id_user'] ?? 0);
    if ($id <= 0) {
        Session::flash('error', 'Identifiant utilisateur non spécifié.');
        redirect('/module?key=utilisateurs');
    }

    try {
        User::delete($id, (int)$admin['id_user']);
        Session::flash('success', "L'utilisateur a été définitivement supprimé de la plateforme.");
    } catch (InvalidArgumentException|RuntimeException $e) {
        Session::flash('error', $e->getMessage());
    } catch (Throwable $e) {
        Session::flash('error', 'Impossible de supprimer cet utilisateur en raison de contraintes relationnelles.');
    }

    redirect('/module?key=utilisateurs');
}

function user_controller_profile(UserController $controller): void
{
    $user = Auth::requireUser();
    $modules = Module::available($user);
    $freshUser = User::find((int)$user['id_user']) ?: $user;

    $controller->render('dashboard/profile', [
        'title'       => 'Mon Profil & Paramètres',
        'currentPage' => 'profil',
        'user'        => $freshUser,
        'modules'     => $modules,
        'rolesList'   => User::roles(),
        'regions'     => Product::regions(),
    ], 'back');
}

function user_controller_update_profile(UserController $controller): void
{
    $user = Auth::requireUser();
    Auth::csrf();

    try {
        $avatarName = $controller->handleImageUpload('avatar', 'avatars', 'avatar');
        if (isset($_POST['remove_avatar']) && $_POST['remove_avatar'] === '1') {
            $avatarName = '';
        }
        User::updateProfile((int)$user['id_user'], $_POST, $avatarName);
        Session::flash('success', 'Vos informations et votre photo de profil ont été mises à jour avec succès.');
    } catch (InvalidArgumentException $e) {
        Session::flash('error', $e->getMessage());
    } catch (Throwable $e) {
        Session::flash('error', 'Erreur lors de la mise à jour de votre profil.');
    }

    redirect('/profil');
}
