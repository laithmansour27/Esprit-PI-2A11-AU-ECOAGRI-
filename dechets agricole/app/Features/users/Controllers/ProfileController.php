<?php

class ProfileController extends Controller
{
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
                    $users = new UsersController();
                    if ($users->emailTaken($email, $user['id_user'])) {
                        $error = 'Cette adresse e-mail est déjà associée à un compte.';
                    } else {
                        $users->updateProfile(
                            $user['id_user'],
                            new UserModel($prenom . ' ' . $nom, $email, $user['role'], (int)$user['id_user'], $phone, null, $newPassword)
                        );
                        set_flash('success', 'Votre profil a été mis à jour.');
                        redirect_to('profile');
                    }
                } catch (RuntimeException $exception) {
                    $error = $exception->getMessage();
                }
            }
        }

        $users = new UsersController();
        $row = $users->findById($user['id_user']);
        $names = $users->splitName($row ? $row->getNom() : $user['nom']);
        $profileData = array(
            'id' => (string)$user['id_user'],
            'prenom' => $names[0],
            'nom' => $names[1],
            'email' => $row ? $row->getEmail() : $user['email'],
            'telephone' => $row ? $row->getTelephone() : $user['telephone'],
            'role' => $users->roleLabel($user['role']),
            'date' => $row ? substr((string)$row->getDateCreation(), 0, 10) : ''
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
            'roleLabel' => $users->roleLabel($user['role']),
            'initial' => mb_strtoupper(mb_substr($names[0] !== '' ? $names[0] : $user['nom'], 0, 1, 'UTF-8'), 'UTF-8'),
        ));
    }
}
