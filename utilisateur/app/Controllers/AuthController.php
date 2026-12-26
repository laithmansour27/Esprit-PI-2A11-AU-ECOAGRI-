<?php

class AuthController extends Controller
{
    public function register()
    {
        $user = current_user();
        if ($user !== null) {
            redirect_to('home');
        }

        $error = null;
        $roles = array(
            'agriculteur' => 'Agriculteur',
            'conseiller' => 'Conseiller',
            'acheteur' => 'Acheteur',
        );
        $regions = UserModel::regions();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $firstName = post_string('prenom');
            $lastName = post_string('nom');
            $name = trim($firstName . ' ' . $lastName);
            $email = strtolower(post_string('email'));
            $telephone = post_string('telephone');
            $role = post_string('role');
            $region = post_string('region');
            $password = post_string('password', false);
            $confirmation = post_string('password2', false);
            $phoneDigits = preg_replace('/\D+/', '', $telephone);

            if (
                mb_strlen($firstName, 'UTF-8') < 2
                || mb_strlen($lastName, 'UTF-8') < 2
                || mb_strlen($name, 'UTF-8') > 100
                || !filter_var($email, FILTER_VALIDATE_EMAIL)
                || strlen($email) > 150
                || strlen($telephone) > 20
                || strlen($phoneDigits) < 8
                || !array_key_exists($role, $roles)
                || !in_array($region, $regions, true)
                || post_string('cgu') !== '1'
            ) {
                $error = 'Vérifiez les informations saisies et acceptez les conditions.';
            } elseif (strlen($password) < 8) {
                $error = 'Le mot de passe doit contenir au moins 8 caractères.';
            } elseif (!hash_equals($password, $confirmation)) {
                $error = 'Les deux mots de passe ne correspondent pas.';
            } else {
                try {
                    if (UserModel::emailTaken($email)) {
                        $error = 'Cette adresse e-mail est déjà associée à un compte.';
                    } else {
                        UserModel::create($name, $email, $password, $telephone, $region, $role);
                        set_flash('success', 'Votre compte est créé. Vous pouvez maintenant vous connecter.');
                        redirect_to('login');
                    }
                } catch (PDOException $exception) {
                    error_log($exception->getMessage());
                    $error = 'Impossible de créer le compte pour le moment.';
                }
            }
        }

        $this->render('register.php', array(
            'pageTitle' => 'Inscription | ECOAGRI',
            'user' => null,
            'error' => $error,
            'roles' => $roles,
            'regions' => $regions,
            'extraStylesheet' => 'css/registration.css',
            'extraScript' => 'js/registration.js',
        ));
    }

    public function login()
    {
        if (current_user() !== null) {
            redirect_to('home');
        }

        $error = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
                        redirect_to('home');
                    }
                } catch (PDOException $exception) {
                    error_log($exception->getMessage());
                    $error = 'Connexion à la base de données impossible.';
                }
            }
        }

        $this->render('login.php', array(
            'pageTitle' => 'Connexion | ECOAGRI',
            'user' => null,
            'error' => $error,
        ));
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
