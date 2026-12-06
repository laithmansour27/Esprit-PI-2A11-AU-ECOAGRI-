<?php

require_once __DIR__ . '/impl/UserControllerImpl.php';

class UserController extends Controller
{
    public function index(): void
    {
        user_controller_index($this);
    }

    public function create(): void
    {
        user_controller_create($this);
    }

    public function update(): void
    {
        user_controller_update($this);
    }

    public function delete(): void
    {
        user_controller_delete($this);
    }

    public function profile(): void
    {
        user_controller_profile($this);
    }

    public function updateProfile(): void
    {
        user_controller_update_profile($this);
    }
}
