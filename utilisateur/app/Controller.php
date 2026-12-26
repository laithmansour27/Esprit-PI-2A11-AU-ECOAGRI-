<?php

abstract class Controller
{
    protected function render($view, $data = array())
    {
        $viewPath = __DIR__ . DIRECTORY_SEPARATOR . 'Views' . DIRECTORY_SEPARATOR . $view;
        if (!is_file($viewPath)) {
            throw new RuntimeException('Vue introuvable.');
        }

        extract($data, EXTR_SKIP);
        if (!array_key_exists('user', $data)) {
            $user = current_user();
        }
        $flash = take_flash();
        require __DIR__ . DIRECTORY_SEPARATOR . 'Views' . DIRECTORY_SEPARATOR . 'layout.php';
    }
}
