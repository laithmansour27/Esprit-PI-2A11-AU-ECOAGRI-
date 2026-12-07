<?php

class MarketplaceController extends Controller
{
    public function index()
    {
        $this->render('marketplace/marketplace.php', array('user' => current_user()));
    }
}
