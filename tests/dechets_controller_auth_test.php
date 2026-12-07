<?php

require dirname(__DIR__) . '/app/Core/bootstrap.php';

function expect_value($expected, $actual, $message)
{
    if ($expected !== $actual) {
        throw new RuntimeException($message);
    }
}

/** Expose les helpers d'authentification (hérités de Controller) du DechetsController. */
class DechetsControllerProbe extends DechetsController
{
    public function utilisateurCourant()
    {
        return $this->currentUser();
    }
}

$controller = new DechetsControllerProbe();
unset($_SESSION['user_id']);
expect_value(PHP_SESSION_ACTIVE, session_status(), 'Bootstrap should already have started the session.');
expect_value(null, $controller->utilisateurCourant(), 'No authenticated user should return null.');
expect_value(PHP_SESSION_ACTIVE, session_status(), 'The controller should reuse an active session.');
expect_value(true, method_exists($controller, 'requireLogin'), 'The controller should inherit the login requirement helper.');
foreach (array('index', 'store', 'update', 'destroy', 'storeType') as $action) {
    expect_value(true, method_exists($controller, $action), "DechetsController::$action is missing.");
}

session_write_close();
expect_value(PHP_SESSION_NONE, session_status(), 'The test should close the session before checking lazy startup.');
expect_value(null, $controller->utilisateurCourant(), 'No authenticated user should return null after starting a session.');
expect_value(PHP_SESSION_ACTIVE, session_status(), 'The controller should start a missing session.');

echo "Dechets controller auth checks passed.\n";
