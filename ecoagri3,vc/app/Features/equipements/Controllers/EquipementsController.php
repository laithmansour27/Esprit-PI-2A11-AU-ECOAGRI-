<?php

class EquipementsController extends Controller
{
    public function index()
    {
        $this->render('equipements/equipements.php', array('user' => current_user()));
    }
}
