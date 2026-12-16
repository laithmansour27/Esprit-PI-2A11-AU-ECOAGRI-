<?php

/**
 * Routeur : associe chaque route (page) ou action d'API à un contrôleur.
 *
 * Pages : index.php?route=<page>
 * API   : index.php?route=api&module=<module>&action=<action>  (POST JSON)
 *         index.php?route=api  (GET) -> état complet de l'application
 */
class Router
{
    /** Pages accessibles sans être connecté. */
    const PUBLIC_ROUTES = array('home', 'login', 'register', 'nos-parcelles');

    /** route => array(Contrôleur, méthode) */
    const PAGES = array(
        'home'        => array('HomeController', 'index'),
        'dashboard'   => array('DashboardController', 'index'),
        'parcelles'   => array('ParcelleController', 'index'),
        'nos-parcelles' => array('ParcelleController', 'decouvrir'), // Front Office public (vitrine)
        'culture-3d'  => array('ParcelleController', 'image3d'),   // image 3D d'une culture (Back Office)

        // Back Office (administrateur)
        'admin'             => array('AdminController', 'index'),
        'admin-parcelles'   => array('ParcelleController', 'admin'),
        'admin-irrigation'  => array('AdminController', 'irrigation'),
        'admin-equipements' => array('AdminController', 'equipements'),
        'admin-dechets'     => array('AdminController', 'dechets'),
        'admin-marketplace' => array('AdminController', 'marketplace'),
        'admin-conseils'    => array('AdminController', 'conseils'),

        'irrigation'  => array('IrrigationController', 'index'),
        'marketplace' => array('MarketplaceController', 'index'),
        'dechets'     => array('DechetsController', 'index'),
        'conseils'    => array('ConseilsController', 'index'),
        'equipements' => array('EquipementsController', 'index'),
        'users'       => array('UsersController', 'index'),
        'profile'     => array('ProfileController', 'index'),
        'login'       => array('AuthController', 'login'),
        'register'    => array('AuthController', 'register'),
        'logout'      => array('AuthController', 'logout'),
    );

    /** "module.action" => array(Contrôleur, méthode) */
    const API = array(
        // Utilisateurs & profil
        'users.list'            => array('UsersController', 'all'),
        'users.create'          => array('UsersController', 'store'),
        'users.update'          => array('UsersController', 'update'),
        'users.delete'          => array('UsersController', 'destroy'),
        'profile.get'           => array('ProfileController', 'show'),
        'profile.update'        => array('ProfileController', 'update'),

        // Parcelles & cultures
        'parcelles.list'        => array('ParcelleController', 'all'),
        'parcelles.create'      => array('ParcelleController', 'store'),
        'parcelles.update'      => array('ParcelleController', 'update'),
        'parcelles.delete'      => array('ParcelleController', 'destroy'),
        'parcelles.restore'     => array('ParcelleController', 'restore'),   // administrateur uniquement
        'cultures.create'       => array('CultureController', 'store'),
        'cultures.update'       => array('CultureController', 'update'),
        'cultures.delete'       => array('CultureController', 'destroy'),

        // Irrigation & sources d'eau
        'sources.create'        => array('SourceEauController', 'store'),
        'sources.delete'        => array('SourceEauController', 'destroy'),
        'irrigations.create'    => array('IrrigationController', 'store'),
        'irrigations.delete'    => array('IrrigationController', 'destroy'),

        // Équipements & maintenances
        'equipements.create'    => array('EquipementsController', 'store'),
        'equipements.update'    => array('EquipementsController', 'update'),
        'equipements.delete'    => array('EquipementsController', 'destroy'),
        'maintenances.create'   => array('MaintenanceController', 'store'),

        // Déchets agricoles, suivi, entreprises, enchères
        'waste.create'          => array('DechetsController', 'store'),
        'waste.update'          => array('DechetsController', 'update'),
        'waste.delete'          => array('DechetsController', 'destroy'),
        'wasteTypes.create'     => array('DechetsController', 'storeType'),
        'wastePlans.create'     => array('SuiviDechetController', 'store'),
        'wastePlans.update'     => array('SuiviDechetController', 'update'),
        'wasteCompanies.create' => array('EntrepriseTraitementController', 'store'),
        'wasteCompanies.toggle' => array('EntrepriseTraitementController', 'toggle'),
        'auctions.create'       => array('EnchereController', 'store'),
        'auctions.update'       => array('EnchereController', 'update'),
        'auctions.bid'          => array('EnchereController', 'bid'),
        'auctions.delete'       => array('EnchereController', 'destroy'),

        // Conseils & alertes
        'conseils.create'       => array('ConseilsController', 'store'),
        'alertes.create'        => array('ConseilsController', 'store'),
        'publications.delete'   => array('ConseilsController', 'destroy'),

        // Marketplace
        'products.create'       => array('MarketplaceController', 'store'),
        'products.moderate'     => array('MarketplaceController', 'moderate'),
        'products.delete'       => array('MarketplaceController', 'destroy'),
        'orders.create'         => array('CommandeController', 'store'),
    );

    public function dispatch()
    {
        $route = isset($_GET['route']) ? (string)$_GET['route'] : 'home';

        if ($route === 'api') {
            $this->dispatchApi();
            return;
        }

        if (!isset(self::PAGES[$route])) {
            http_response_code(404);
            exit('Page introuvable.');
        }

        if (!in_array($route, self::PUBLIC_ROUTES, true) && current_user() === null) {
            set_flash('error', 'Connectez-vous ou créez un compte pour accéder à cette page.');
            redirect_to('login');
        }

        $this->call(self::PAGES[$route]);
    }

    private function dispatchApi()
    {
        try {
            if (current_user() === null) {
                json_response(false, null, 'Connectez-vous ou créez un compte pour accéder à cette page.', 401);
            }

            $module = isset($_GET['module']) ? (string)$_GET['module'] : '';
            $action = isset($_GET['action']) ? (string)$_GET['action'] : '';

            // Lecture de l'état complet (GET ou module "state")
            if ($module === '' || $module === 'state' || $_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->call(array('StateController', 'index'));
                return;
            }

            $key = $module . '.' . $action;
            if (!isset(self::API[$key])) {
                json_response(false, null, 'Action inconnue : ' . $key);
            }

            // Le contrôleur RETOURNE les données ; c'est le Router qui les envoie (JSON).
            $result = $this->call(self::API[$key]);
            if ($result !== null) {
                json_response(true, $result);
            }
        } catch (ValidationException $e) {
            json_response(false, array('errors' => $e->getErrors()), $e->getMessage(), 422);
        } catch (PDOException $e) {
            json_response(false, null, 'Erreur base de données : ' . $e->getMessage());
        } catch (Exception $e) {
            json_response(false, null, $e->getMessage());
        }
    }

    private function call(array $target)
    {
        list($controllerClass, $method) = $target;
        $controller = new $controllerClass();
        return $controller->$method();
    }
}
