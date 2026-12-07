<?php

class ConseilsController extends Controller
{
    public function index()
    {
        $this->render('conseils/conseils.php', array('user' => current_user()));
    }
}
