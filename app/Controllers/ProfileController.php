<?php

/**
 * Profil de l'utilisateur connecté.
 */
class ProfileController extends Controller
{
    /** Page : affichage et mise à jour du profil (formulaire classique POST). */
    public function index()
    {
        $user = require_login();
        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $prenom = post_string('prenom');
            $nom = post_string('nom');
            $email = strtolower(post_string('email'));
            $phone = post_string('telephone');
            $newPassword = post_string('password', false);
            $confirmation = post_string('password_confirm', false);

            if (mb_strlen($prenom, 'UTF-8') < 2 || mb_strlen($nom, 'UTF-8') < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Vérifiez votre prénom, votre nom et votre adresse e-mail.';
            } elseif (($newPassword !== '' || $confirmation !== '') && (!hash_equals($newPassword, $confirmation) || strlen($newPassword) < 6)) {
                $error = 'Le nouveau mot de passe doit contenir au moins 6 caractères et les deux champs doivent correspondre.';
            } else {
                try {
                    if (UserModel::emailTaken($email, $user['id_user'])) {
                        $error = 'Cette adresse e-mail est déjà associée à un compte.';
                    } else {
                        UserModel::updateProfile($user['id_user'], $prenom . ' ' . $nom, $email, $phone, $newPassword);
                        set_flash('success', 'Votre profil a été mis à jour.');
                        redirect_to('profile');
                    }
                } catch (RuntimeException $exception) {
                    $error = $exception->getMessage();
                }
            }
        }

        $row = UserModel::findById($user['id_user']);
        $names = UserModel::splitName($row ? $row['nom'] : $user['nom']);
        $profileData = array(
            'id' => (string)$user['id_user'],
            'prenom' => $names[0],
            'nom' => $names[1],
            'email' => $row ? $row['email'] : $user['email'],
            'telephone' => $row ? $row['telephone'] : $user['telephone'],
            'role' => UserModel::roleLabel($user['role']),
            'date' => $row ? substr((string)$row['date_creation'], 0, 10) : ''
        );

        $formData = $profileData;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $formData['prenom'] = post_string('prenom');
            $formData['nom'] = post_string('nom');
            $formData['email'] = post_string('email');
            $formData['telephone'] = post_string('telephone');
        }

        $this->render('users/profile.php', array(
            'user' => $user,
            'error' => $error,
            'profileData' => $profileData,
            'formData' => $formData,
            'profileJson' => json_encode($profileData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT),
            'roleLabel' => UserModel::roleLabel($user['role']),
            'initial' => mb_strtoupper(mb_substr($names[0] !== '' ? $names[0] : $user['nom'], 0, 1, 'UTF-8'), 'UTF-8'),
        ));
    }

    /** API : profile.get */
    public function show()
    {
        $this->success($this->profileUser());
    }

    /** API : profile.update */
    public function update()
    {
        $current = $this->profileUser();
        $prenom = $this->input('prenom');
        $nom = $this->input('nom');
        $email = strtolower($this->input('email'));
        $telephone = $this->input('telephone');
        $password = $this->inputRaw('password');

        if ($prenom === '' || $nom === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->fail('Prénom, nom et email valide obligatoires.');
        }
        if ($password !== '' && strlen($password) < 6) {
            $this->fail('Le mot de passe doit contenir au moins 6 caractères.');
        }
        if (UserModel::emailTaken($email, $current['id'])) {
            $this->fail('Cette adresse e-mail est déjà associée à un compte.');
        }
        UserModel::updateProfile($current['id'], $prenom . ' ' . $nom, $email, $telephone, $password);
        $this->success($this->profileUser());
    }

    private function profileUser()
    {
        $user = current_user();
        if ($user === null) {
            $this->fail('Connectez-vous pour accéder à votre profil.');
        }
        $row = UserModel::findById($user['id_user']);
        if (!$row) {
            $this->fail('Profil introuvable.');
        }
        return UserModel::payload($row);
    }
}
