<?php
declare(strict_types=1);

class HomeController extends GeneralController
{
    public function index(): void
    {
        $this->render('home/index', [
            'title' => 'Cultivons demain',
            'currentPage' => 'accueil',
            'modules' => GeneralController::publicModuleDefinitions(),
        ]);
    }

    public function services(): void
    {
        $this->render('home/services', [
            'title' => 'Nos solutions',
            'currentPage' => 'services',
            'modules' => GeneralController::publicModuleDefinitions(),
        ]);
    }

    public function project(): void
    {
        $this->render('home/project', [
            'title' => 'Notre projet',
            'currentPage' => 'projet',
        ]);
    }

    public function notFound(): void
    {
        http_response_code(404);

        $this->render('errors/404', [
            'title' => 'Page introuvable',
            'currentPage' => '',
        ]);
    }
}
