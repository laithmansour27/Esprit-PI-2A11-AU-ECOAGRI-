<?php

class ParcellesController extends Controller
{
    public function index()
    {
        $this->render('parcelles/parcelles.php', array('user' => current_user()));
    }
}
