<?php

class HomeController extends Controller
{
    public function intro()
    {
        $this->render('home/intro.php');
    }

    public function index()
    {
        $user = current_user();
        $this->render('home/home.php', array(
            'user' => $user,
            'roleLabel' => $user ? ucfirst($user['role']) : null,
            'initial' => $user ? mb_strtoupper(mb_substr($user['nom'], 0, 1, 'UTF-8'), 'UTF-8') : null,
        ));
    }
}
