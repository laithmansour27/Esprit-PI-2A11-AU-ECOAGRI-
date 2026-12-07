<?php

class AuthController extends Controller
{
    public function login()
    {
        $error = null;
        $user = null;
        try {
            $user = current_user();
        } catch (RuntimeException $exception) {
            $error = $exception->getMessage();
        }

        if ($user !== null) {
            redirect_to(home_route($user));
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error === null) {
            verify_csrf();
            $email = strtolower(post_string('email'));
            $password = post_string('password', false);

            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
                $error = 'Vérifiez votre adresse e-mail et votre mot de passe.';
            } else {
                try {
                    $account = UserModel::findByEmail($email);
                    if ($account === null || !UserModel::passwordMatches($account['mot_de_passe'], $password)) {
                        $error = 'Adresse e-mail ou mot de passe incorrect.';
                    } else {
                        UserModel::upgradePasswordIfNeeded($account['id_user'], $account['mot_de_passe'], $password);
                        session_regenerate_id(true);
                        $_SESSION['user_id'] = (int)$account['id_user'];
                        unset($_SESSION['csrf_token']);
                        redirect_to(home_route($account));
                    }
                } catch (RuntimeException $exception) {
                    $error = $exception->getMessage();
                }
            }
        }

        $this->render('users/login.php', array('error' => $error));
    }

    public function register()
    {
        $error = null;
        try {
            $current = current_user();
            if ($current !== null) {
                redirect_to(home_route($current));
            }
        } catch (RuntimeException $exception) {
            $error = $exception->getMessage();
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error === null) {
            verify_csrf();
            $name = post_string('nom');
            $phone = post_string('telephone');
            $role = post_string('role');
            $email = strtolower(post_string('email'));
            $password = post_string('password', false);
            $confirmation = post_string('password_confirmation', false);
            $allowedRoles = array('agriculteur', 'conseiller', 'acheteur');

            if (mb_strlen($name, 'UTF-8') < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || !in_array($role, $allowedRoles, true)) {
                $error = 'Vérifiez les informations saisies.';
            } elseif (strlen($password) < 8) {
                $error = 'Le mot de passe doit contenir au moins 8 caractères.';
            } elseif (!hash_equals($password, $confirmation)) {
                $error = 'Les deux mots de passe ne correspondent pas.';
            } else {
                try {
                    if (UserModel::emailTaken($email)) {
                        $error = 'Cette adresse e-mail est déjà associée à un compte.';
                    } else {
                        UserModel::create($name, $email, $password, $phone, $role);
                        set_flash('success', 'Votre compte est créé. Vous pouvez maintenant vous connecter.');
                        redirect_to('login');
                    }
                } catch (RuntimeException $exception) {
                    $error = $exception->getMessage();
                }
            }
        }

        $this->render('users/register.php', array('error' => $error));
    }

    public function logout()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            exit('Méthode non autorisée.');
        }

        verify_csrf();
        $_SESSION = array();
        session_regenerate_id(true);
        set_flash('success', 'Vous êtes déconnecté.');
        redirect_to('home');
    }

}
