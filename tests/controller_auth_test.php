<?php

require dirname(__DIR__) . '/app/Core/bootstrap.php';

function expect_value($expected, $actual, $message)
{
    if ($expected !== $actual) {
        throw new RuntimeException($message);
    }
}

/** Expose les helpers protégés du contrôleur de base pour le test. */
class AuthProbeController extends Controller
{
    public function user()
    {
        return $this->currentUser();
    }
}

$controller = new AuthProbeController();
unset($_SESSION['user_id']);
expect_value(PHP_SESSION_ACTIVE, session_status(), 'Bootstrap should already have started the session.');
expect_value(null, $controller->user(), 'No authenticated user should return null.');
expect_value(PHP_SESSION_ACTIVE, session_status(), 'The controller should reuse an active session.');
expect_value(true, method_exists('DechetsController', 'index'), 'DechetsController should be autoloaded from app/Controllers.');

session_write_close();
expect_value(PHP_SESSION_NONE, session_status(), 'The test should close the session before checking lazy startup.');
expect_value(null, $controller->user(), 'No authenticated user should return null after starting a session.');
expect_value(PHP_SESSION_ACTIVE, session_status(), 'The controller should start a missing session.');

// Chaque action d'API du routeur doit pointer vers une méthode existante.
foreach (array_merge(Router::PAGES, Router::API) as $key => $target) {
    list($class, $method) = $target;
    expect_value(true, method_exists($class, $method), "Route $key -> $class::$method introuvable.");
}

echo "Controller auth and routing checks passed.\n";
