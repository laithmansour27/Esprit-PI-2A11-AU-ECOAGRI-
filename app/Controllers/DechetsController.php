<?php
declare(strict_types=1);

class DechetsController extends GeneralController
{
    public function index(): void
    {
        $user = GeneralController::requireRole(['agriculteur', 'administrateur']);

        $this->render(
            'dechets/index',
            [
                'user' => $user,
                'modules' => GeneralController::availableModules($user),
                'title' => 'Déchets agricoles',
                'currentPage' => 'dechets',
                'extraCss' => [
                    'dechets/css/dechets.css',
                    'dechets/css/encheres.css',
                    'dechets/css/dechets-redesign.css',
                    'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css',
                ],
                'extraJs' => [
                    'dechets/js/api.js',
                    'dechets/js/dechets.js',
                    'dechets/js/suivi.js',
                    'dechets/js/encheres.js',
                    'dechets/js/assistant.js',
                    'dechets/js/tabs.js',
                ],
            ],
            'private'
        );
    }
}
