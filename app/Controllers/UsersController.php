<?php

/**
 * Gestion des utilisateurs (Back Office administrateur).
 */
class UsersController extends Controller
{
    /** Page : liste des utilisateurs (administrateur). */
    public function index()
    {
        $user = require_role(array('administrateur'));
        $initialUsers = array();
        $error = null;

        try {
            foreach (UserModel::all() as $row) {
                $initialUsers[] = UserModel::payload($row);
            }
        } catch (RuntimeException $exception) {
            $error = $exception->getMessage();
        }

        $this->render('users/users.php', array(
            'user' => $user,
            'error' => $error,
            'roleLabel' => ucfirst($user['role']),
            'initial' => mb_strtoupper(mb_substr($user['nom'], 0, 1, 'UTF-8'), 'UTF-8'),
            'usersJson' => json_encode($initialUsers, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT),
        ));
    }

    /** API : users.list */
    public function all()
    {
        $this->requireAdmin();
        $list = array();
        foreach (UserModel::all() as $row) {
            $list[] = UserModel::payload($row);
        }
        $this->success($list);
    }

    /** API : users.create */
    public function store()
    {
        $this->requireAdmin();
        $prenom = $this->input('prenom');
        $nom = $this->input('nom');
        $email = strtolower($this->input('email'));
        $telephone = $this->input('telephone');
        $role = UserModel::roleFromLabel($this->input('role'));
        $password = $this->inputRaw('password');

        if ($prenom === '' || $nom === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->fail('Prénom, nom et email valide obligatoires.');
        }
        if ($role === null) {
            $this->fail('Rôle invalide.');
        }
        if (strlen($password) < 6) {
            $this->fail('Le mot de passe doit contenir au moins 6 caractères.');
        }
        if (UserModel::emailTaken($email)) {
            $this->fail('Cet email est déjà utilisé.');
        }

        $id = UserModel::create($prenom . ' ' . $nom, $email, $password, $telephone, $role);
        $this->success(array(
            'id' => $id,
            'prenom' => $prenom,
            'nom' => $nom,
            'email' => $email,
            'telephone' => $telephone,
            'role' => UserModel::roleLabel($role),
            'date' => date('Y-m-d')
        ));
    }

    /** API : users.update */
    public function update()
    {
        $this->requireAdmin();
        $id = $this->inputInt('id');
        $prenom = $this->input('prenom');
        $nom = $this->input('nom');
        $email = strtolower($this->input('email'));
        $telephone = $this->input('telephone');
        $role = UserModel::roleFromLabel($this->input('role'));
        $password = $this->inputRaw('password');

        if ($id <= 0 || $prenom === '' || $nom === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $role === null) {
            $this->fail('Données utilisateur invalides.');
        }
        if ($password !== '' && strlen($password) < 6) {
            $this->fail('Le mot de passe doit contenir au moins 6 caractères.');
        }
        if (UserModel::emailTaken($email, $id)) {
            $this->fail('Cet email est déjà utilisé par un autre compte.');
        }

        UserModel::update($id, $prenom . ' ' . $nom, $email, $telephone, $role, $password);
        $updated = UserModel::findById($id);
        $this->success($updated ? UserModel::payload($updated) : array('id' => (string)$id));
    }

    /** API : users.delete */
    public function destroy()
    {
        $admin = $this->requireAdmin();
        $id = $this->inputInt('id');
        if ($id <= 0) {
            $this->fail('Identifiant invalide.');
        }
        if ($id === (int)$admin['id_user']) {
            $this->fail('Vous ne pouvez pas supprimer votre propre compte.');
        }
        UserModel::delete($id);
        $this->success(array('id' => (string)$id));
    }
}
