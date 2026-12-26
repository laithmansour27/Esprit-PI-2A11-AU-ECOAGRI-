<?php

class HomeController extends Controller
{
    public function index()
    {
        $this->render('home.php', array(
            'pageTitle' => 'Accueil | ECOAGRI',
            'user' => current_user(),
        ));
    }
}
