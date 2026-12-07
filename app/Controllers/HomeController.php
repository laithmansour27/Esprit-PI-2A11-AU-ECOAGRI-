<?php

class HomeController extends Controller
{
    public function index()
    {
        $user = current_user();
        // L'administrateur n'a pas accès à la page d'accueil : il reste dans le Back Office.
        if ($user !== null && $user['role'] === 'administrateur') {
            redirect_to('admin');
        }
        $this->render('home/home.php', array(
            'user' => $user,
            'roleLabel' => $user ? ucfirst($user['role']) : null,
            'initial' => $user ? mb_strtoupper(mb_substr($user['nom'], 0, 1, 'UTF-8'), 'UTF-8') : null,
        ));
    }
}
