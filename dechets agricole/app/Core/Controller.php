<?php

class Controller
{
    protected function render($view, array $data = array())
    {
        $parts = explode('/', $view);
        if (count($parts) !== 2 || in_array('..', $parts, true)) {
            throw new InvalidArgumentException('Vue invalide.');
        }

        $viewFile = dirname(__DIR__) . '/Features/' . $parts[0] . '/Views/' . $parts[1];
        if (!is_file($viewFile)) {
            throw new RuntimeException('Vue introuvable : ' . $view);
        }

        extract($data, EXTR_SKIP);
        require $viewFile;
    }
}
