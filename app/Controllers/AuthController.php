<?php

require_once __DIR__ . '/impl/AuthControllerImpl.php';

class AuthController extends Controller
{
    public function login(): void
    {
        auth_controller_login($this);
    }

    public function register(): void
    {
        auth_controller_register($this);
    }

    public function logout(): void
    {
        auth_controller_logout($this);
    }
}
