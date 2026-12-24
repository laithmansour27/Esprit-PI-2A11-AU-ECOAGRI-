<?php

class UsersController extends Controller
{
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
}
