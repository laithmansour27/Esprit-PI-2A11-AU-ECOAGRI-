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
            redirect_to('dashboard');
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
                        session_regenerate_id(true);
                        $_SESSION['user_id'] = (int)$account['id_user'];
                        unset($_SESSION['csrf_token']);
                        redirect_to('dashboard');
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
        $regions = array(
            'Ariana', 'Béja', 'Ben Arous', 'Bizerte', 'Gabès', 'Gafsa',
            'Jendouba', 'Kairouan', 'Kasserine', 'Kébili', 'Le Kef',
            'Mahdia', 'La Manouba', 'Médenine', 'Monastir', 'Nabeul',
            'Sfax', 'Sidi Bouzid', 'Siliana', 'Sousse', 'Tataouine',
            'Tozeur', 'Tunis', 'Zaghouan', 'Autre'
        );
        try {
            if (current_user() !== null) {
                redirect_to('dashboard');
            }
        } catch (RuntimeException $exception) {
            $error = $exception->getMessage();
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error === null) {
            verify_csrf();
            $firstName = post_string('prenom');
            $lastName = post_string('nom');
            $name = trim($firstName . ' ' . $lastName);
            $phone = post_string('telephone');
            $region = post_string('region');
            $role = post_string('role');
            $email = strtolower(post_string('email'));
            $password = post_string('password', false);
            $confirmation = post_string('password_confirmation', false);
            $termsAccepted = post_string('terms') === '1';
            $allowedRoles = array('agriculteur', 'conseiller', 'acheteur');

            if (
                mb_strlen($firstName, 'UTF-8') < 2
                || mb_strlen($lastName, 'UTF-8') < 2
                || mb_strlen($name, 'UTF-8') > 100
                || !filter_var($email, FILTER_VALIDATE_EMAIL)
                || strlen($email) > 150
                || mb_strlen($phone, 'UTF-8') < 8
                || mb_strlen($phone, 'UTF-8') > 20
                || !in_array($region, $regions, true)
                || !in_array($role, $allowedRoles, true)
                || !$termsAccepted
            ) {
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
                        UserModel::create($name, $email, $password, $phone, $role, $region);
                        set_flash('success', 'Votre compte est créé. Vous pouvez maintenant vous connecter.');
                        redirect_to('login');
                    }
                } catch (RuntimeException $exception) {
                    $error = $exception->getMessage();
                }
            }
        }

        $this->render('users/register.php', array('error' => $error, 'regions' => $regions));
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
