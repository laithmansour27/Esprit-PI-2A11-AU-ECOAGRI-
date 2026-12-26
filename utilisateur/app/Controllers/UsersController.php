<?php

class UsersController extends Controller
{
    public function index()
    {
        $user = require_admin();
        $users = array();
        $error = null;

        try {
            $users = UserModel::all();
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $error = 'Impossible de charger les utilisateurs.';
        }

        $this->render('users.php', array(
            'pageTitle' => 'Gestion des utilisateurs | ECOAGRI',
            'user' => $user,
            'users' => $users,
            'error' => $error,
        ));
    }

    public function delete()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            exit('Méthode non autorisée.');
        }

        $admin = require_admin();
        verify_csrf();
        $id = (int)post_string('id');

        if ($id <= 0 || $id === (int)$admin['id_user']) {
            set_flash('error', 'Identifiant invalide ou suppression de votre propre compte interdite.');
            redirect_to('users');
        }

        try {
            UserModel::delete($id);
            set_flash('success', 'Utilisateur supprimé.');
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            set_flash('error', 'Impossible de supprimer cet utilisateur.');
        }
        redirect_to('users');
    }
}
