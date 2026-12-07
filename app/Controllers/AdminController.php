<?php

/**
 * Back Office : pages d'administration de toutes les gestions (administrateur uniquement).
 * Chaque page lit les données via AdminModel (jointures) et les affiche dans app/Views/admin/.
 * Les actions (supprimer, publier, activer…) passent par l'API JSON des contrôleurs de chaque gestion.
 */
class AdminController extends Controller
{
    /** Vue d'ensemble du Back Office. */
    public function index()
    {
        $this->page('admin/index.php', function () {
            return array(
                'overview' => AdminModel::overview(),
                'todo' => AdminModel::todo(),
                'recentUsers' => AdminModel::recentUsers(),
                'userStats' => UserModel::roleStats(),
            );
        });
    }

    public function irrigation()
    {
        $this->page('admin/irrigation.php', function () {
            return array(
                'irrigations' => AdminModel::irrigations(),
                'sources' => AdminModel::sources(),
            );
        });
    }

    public function equipements()
    {
        $this->page('admin/equipements.php', function () {
            return array(
                'equipements' => AdminModel::equipements(),
                'maintenances' => AdminModel::maintenances(),
            );
        });
    }

    public function dechets()
    {
        $this->page('admin/dechets.php', function () {
            return array(
                'dechets' => AdminModel::dechets(),
                'entreprises' => AdminModel::entreprises(),
                'encheres' => AdminModel::encheres(),
                'planStats' => SuiviDechetModel::stats(),
            );
        });
    }

    public function marketplace()
    {
        $this->page('admin/marketplace.php', function () {
            return array(
                'produits' => AdminModel::produits(),
                'commandes' => AdminModel::commandes(),
            );
        });
    }

    public function conseils()
    {
        $this->page('admin/conseils.php', function () {
            return array('publications' => ConseilModel::all());
        });
    }

    /**
     * Rendu commun : contrôle d'accès administrateur, chargement des données,
     * gestion de l'erreur de base de données.
     */
    private function page($view, callable $loader)
    {
        $user = require_role(array('administrateur'));
        $data = array();
        $error = null;
        try {
            $data = $loader();
        } catch (RuntimeException $exception) {
            $error = $exception->getMessage();
        }
        $this->render($view, $data + array('user' => $user, 'error' => $error));
    }
}
