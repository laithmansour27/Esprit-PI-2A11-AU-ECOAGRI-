<?php

class DechetsController extends Controller
{
    public function index()
    {
        $this->render('dechets/dechets.php', array('user' => current_user()));
    }
}
