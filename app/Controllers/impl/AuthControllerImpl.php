<?php

function auth_controller_login(AuthController $controller): void
{
    if (Auth::user()) {
        redirect('/dashboard');
    }

    $demo = $_GET['demo'] ?? null;
    if ($demo) {
        $demoMap = [
            'agriculteur' => ['email' => 'agriculteur@ecoagri.tn', 'dest' => '/module?key=marketplace'],
            'acheteur'    => ['email' => 'acheteur@ecoagri.tn',    'dest' => '/module?key=marketplace'],
            'admin'       => ['email' => 'admin@ecoagri.tn',       'dest' => '/module?key=utilisateurs'],
            'conseiller'  => ['email' => 'conseiller@ecoagri.tn',  'dest' => '/module?key=conseils'],
        ];
        if (isset($demoMap[$demo])) {
            $target = $demoMap[$demo];
            try {
                $dbUser = User::byEmail($target['email']);
                if ($dbUser) {
                    if (!headers_sent()) {
                        session_regenerate_id(true);
                    }
                    unset($dbUser['mot_de_passe'], $_SESSION['login_attempts'], $_SESSION['login_blocked_until']);
                    $_SESSION['last_activity'] = time();
                    $_SESSION['user'] = $dbUser;
                    Session::flash('success', 'Connecté en mode Démo ' . ucfirst($demo) . '.');
                    redirect($target['dest']);
                    return;
                }
                Session::flash('error', 'Compte de démonstration introuvable dans MySQL. Exécutez la migration initiale.');
            } catch (PDOException $exception) {
                Session::flash('error', 'Connexion aux données indisponible. Vérifiez la configuration MySQL.');
            }
        }
    }

    $error = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        Auth::csrf();
        if (($_SESSION['login_blocked_until'] ?? 0) > time()) {
            $error = 'Trop de tentatives. Réessayez dans quelques minutes.';
        } else {
            try {
                $user = User::byEmail(trim((string)($_POST['email'] ?? '')));
                if ($user && password_verify((string)($_POST['password'] ?? ''), $user['mot_de_passe'])) {
                    if (!headers_sent()) {
                        session_regenerate_id(true);
                    }
                    unset($user['mot_de_passe'], $_SESSION['login_attempts'], $_SESSION['login_blocked_until']);
                    $_SESSION['last_activity'] = time();
                    $_SESSION['user'] = $user;
                    redirect('/dashboard');
                }
                $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
                if ($_SESSION['login_attempts'] >= 5) {
                    $_SESSION['login_blocked_until'] = time() + 300;
                    $_SESSION['login_attempts'] = 0;
                }
                $error = 'Adresse e-mail ou mot de passe incorrect.';
            } catch (PDOException $exception) {
                $error = 'Connexion aux données indisponible. Vérifiez la configuration MySQL.';
            }
        }
    }

    $controller->render('auth/form', [
        'title' => 'Connexion',
        'currentPage' => 'connexion',
        'register' => false,
        'error' => $error,
    ]);
}

function auth_controller_register(AuthController $controller): void
{
    if (Auth::user()) {
        redirect('/dashboard');
    }

    $error = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        Auth::csrf();
        $name = trim((string)($_POST['nom'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $passwordConfirm = (string)($_POST['password_confirmation'] ?? $_POST['confirm_password'] ?? '');
        $role = trim((string)($_POST['role'] ?? ''));
        $telephone = trim((string)($_POST['telephone'] ?? ''));

        if (strlen($name) < 2 || strlen($name) > 100 || strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8 || strlen($password) > 72) {
            $error = 'Indiquez un nom valide, un e-mail et un mot de passe de 8 à 72 caractères.';
        } elseif (User::passwordError($password) !== null) {
            $error = 'Le mot de passe doit contenir au moins une majuscule, une minuscule, un chiffre et un symbole.';
        } elseif ($password !== $passwordConfirm) {
            $error = 'Les mots de passe ne correspondent pas.';
        } elseif (!in_array($role, ['agriculteur', 'conseiller', 'acheteur'], true)) {
            $error = 'Veuillez choisir un profil valide (agriculteur, conseiller ou acheteur).';
        } else {
            try {
                User::create([
                    'nom' => $name,
                    'email' => $email,
                    'password' => $password,
                    'role' => $role,
                    'telephone' => $telephone,
                ]);
                Session::flash('success', 'Compte créé avec succès. Vous pouvez maintenant vous connecter.');
                redirect('/connexion');
            } catch (InvalidArgumentException $exception) {
                $error = $exception->getMessage();
            } catch (PDOException $exception) {
                $error = $exception->getCode() === '23000'
                    ? 'Cette adresse e-mail est déjà utilisée.'
                    : 'Inscription indisponible. Vérifiez la configuration MySQL.';
            } catch (RuntimeException $exception) {
                $error = $exception->getMessage() ?: 'Impossible de créer le compte. Vérifiez les informations saisies.';
            }
        }
    }

    $controller->render('auth/form', [
        'title' => 'Inscription',
        'currentPage' => 'inscription',
        'register' => true,
        'error' => $error,
    ]);
}

function auth_controller_logout(AuthController $controller): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        Auth::csrf();
    }

    unset($_SESSION['user'], $_SESSION['last_activity']);
    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
    }

    Session::start();
    if (!headers_sent()) {
        session_regenerate_id(true);
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: 0');
    }

    Session::flash('success', 'Vous êtes déconnecté.');
    redirect('/connexion');
}
