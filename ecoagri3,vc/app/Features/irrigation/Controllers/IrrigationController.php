<?php

class IrrigationController extends Controller
{
    public function index()
    {
        $this->render('irrigation/irrigation.php', array('user' => current_user()));
    }
}
