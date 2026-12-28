<?php
declare(strict_types=1);

class ProfileController extends GeneralController
{
    public function index(): void
    {
        $user = self::requireUser();
        $userId = (int) ($user['id_user'] ?? 0);

        try {
            $profile = $this->profileModel()->findById($userId);
            if ($profile === null) {
                self::flash('error', 'Votre compte est introuvable.');
                redirect('/connexion');
            }
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            self::flash('error', 'Impossible de charger votre profil pour le moment.');
            redirect('/espace/dashboard');
        }

        $oldValues = $_SESSION['profile_form_old'] ?? [];
        unset($_SESSION['profile_form_old']);
        if (is_array($oldValues)) {
            foreach (['nom', 'email', 'telephone', 'gouvernorat'] as $field) {
                if (isset($oldValues[$field]) && is_string($oldValues[$field])) {
                    $profile[$field] = $oldValues[$field];
                }
            }
        }

        $governorates = Region::noms();
        $currentGovernorate = (string) ($profile['gouvernorat'] ?? '');
        if ($currentGovernorate !== '' && !in_array($currentGovernorate, $governorates, true)) {
            $governorates[] = $currentGovernorate;
            sort($governorates, SORT_STRING);
        }

        $this->render('profile/edit', [
            'title' => 'Mon profil',
            'currentPage' => 'profile',
            'user' => $user,
            'modules' => self::availableModules($user),
            'profile' => $profile,
            'governorates' => $governorates,
            'extraCss' => ['css/profile.css'],
        ], 'private');
    }

    public function update(): void
    {
        $user = self::requireUser();
        self::csrf();

        $userId = (int) ($user['id_user'] ?? 0);
        if ($userId < 1) {
            http_response_code(403);
            exit('Session utilisateur invalide.');
        }

        $name = trim((string) ($_POST['nom'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $telephone = trim((string) ($_POST['telephone'] ?? ''));
        $governorate = trim((string) ($_POST['gouvernorat'] ?? ''));

        $_SESSION['profile_form_old'] = [
            'nom' => $name,
            'email' => $email,
            'telephone' => $telephone,
            'gouvernorat' => $governorate,
        ];

        try {
            $profileModel = $this->profileModel();
            $existingProfile = $profileModel->findById($userId);
            if ($existingProfile === null) {
                unset($_SESSION['profile_form_old']);
                self::flash('error', 'Votre compte est introuvable.');
                redirect('/connexion');
            }

            $governorates = Region::noms();
            $currentGovernorate = (string) ($existingProfile['gouvernorat'] ?? '');
            $validGovernorate = $governorate === ''
                || in_array($governorate, $governorates, true)
                || ($governorate === $currentGovernorate && $currentGovernorate !== '');

            if (
                strlen($name) < 2 ||
                strlen($name) > 100 ||
                strlen($email) > 150 ||
                !filter_var($email, FILTER_VALIDATE_EMAIL) ||
                ($telephone !== '' && !preg_match('/^(\+216)?[0-9]{8}$/', $telephone)) ||
                strlen($governorate) > 80 ||
                !$validGovernorate
            ) {
                self::flash('error', 'Vérifiez votre nom, votre e-mail, votre téléphone et votre gouvernorat.');
                redirect('/espace/profil');
            }

            $profileModel->update(
                $userId,
                $name,
                $email,
                $telephone !== '' ? $telephone : null,
                $governorate !== '' ? $governorate : null
            );

            $_SESSION['user']['nom'] = $name;
            $_SESSION['user']['email'] = $email;
            $_SESSION['user']['telephone'] = $telephone;
            $_SESSION['user']['gouvernorat'] = $governorate;
            unset($_SESSION['profile_form_old']);
            self::flash('success', 'Vos coordonnées ont été mises à jour.');
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $driverCode = isset($exception->errorInfo[1])
                ? (int) $exception->errorInfo[1]
                : 0;
            $message = $driverCode === 1062
                ? 'Cette adresse e-mail est déjà associée à un compte.'
                : 'Impossible de mettre à jour votre profil pour le moment.';
            self::flash('error', $message);
        }

        redirect('/espace/profil');
    }

    private function profileModel(): UserProfile
    {
        return new UserProfile(self::connection());
    }
}
