<?php

require_once dirname(__DIR__) . '/parcelles_helpers.php';

/**
 * CONTROLLER : ParcelleController.
 * Contient les opérations CRUD (Create, Read, Update, Delete) sur la table `parcelles`
 * et fait le lien entre le Model (Parcelle) et les Views.
 *
 *  - GET /parcelles         : vitrine publique, lecture seule (Views/front/parcelles/).
 *  - GET /espace/parcelles  : l'agriculteur gère SES parcelles, l'administrateur TOUTES
 *                             les parcelles (Views/private/parcelles/).
 *
 * Le propriétaire d'une parcelle est l'agriculteur de son exploitation :
 * parcelles -> exploitations -> agriculteurs -> utilisateurs.
 *
 * Suppression LOGIQUE (soft delete) : supprimer une parcelle renseigne `date_suppression`.
 * La ligne, sa photo et ses cultures restent en base ; seules les parcelles actives
 * (date_suppression IS NULL) apparaissent dans les listes. L'administrateur voit l'historique
 * et peut restaurer une parcelle.
 */
class ParcelleController extends ParcelleBaseController
{
    const TYPES_SOL = array(
        'Argileux', 'Argilo-calcaire', 'Argilo-limoneux', 'Argilo-sableux',
        'Caillouteux', 'Calcaire', 'Humifère', 'Limoneux', 'Limono-sableux',
        'Sableux', 'Sablo-limoneux', 'Salin', 'Tourbeux'
    );
    const SURFACE_MAX = 10000; // hectares
    const LOCALISATION_MAX = 150; // taille de la colonne parcelles.localisation

    /** Lecture d'une parcelle avec son type de sol et son propriétaire. */
    const SQL_PARCELLE = "SELECT p.*, t.nom AS type_sol, e.id_agriculteur AS id_user,
                                 COALESCE(NULLIF(p.nom_agriculteur, ''), u.nom) AS nom_exploitant
                          FROM parcelles p
                          JOIN exploitations e ON e.id_exploitation = p.id_exploitation
                          JOIN utilisateurs u ON u.id_user = e.id_agriculteur
                          LEFT JOIN types_sol t ON t.id_type_sol = p.id_type_sol";

    /* =====================================================================
     *  CRUD
     * ===================================================================== */

    /** READ : liste des parcelles ACTIVES (null = toutes, sinon celles de l'utilisateur). */
    public function listParcelles($userId = null)
    {
        $sql = self::SQL_PARCELLE . ' WHERE p.date_suppression IS NULL';
        $params = array();
        if ($userId !== null) {
            $sql .= ' AND e.id_agriculteur = ?';
            $params[] = (int)$userId;
        }
        $query = self::connection()->prepare($sql . ' ORDER BY p.id_parcelle');
        $query->execute($params);

        $list = array();
        foreach ($query->fetchAll() as $row) {
            $list[] = $this->parcelleToArray($this->rowToParcelle($row));
        }
        return $list;
    }

    /**
     * READ : parcelles avec leurs cultures et leur propriétaire (jointure).
     * $etat : 'actives' (par défaut), 'supprimees' (historique) ou 'toutes' (actives puis supprimées).
     */
    public function listParcellesAvecCultures($userId = null, $etat = 'actives')
    {
        $sql = "SELECT p.*, t.nom AS type_sol, e.id_agriculteur AS id_user,
                       COALESCE(NULLIF(p.nom_agriculteur, ''), u.nom) AS nom_exploitant,
                       u.nom AS proprietaire, u.email AS proprietaire_email,
                       c.id_culture, c.nom_culture, c.date_semis, c.date_recolte_prevue, c.statut
                FROM parcelles p
                JOIN exploitations e ON e.id_exploitation = p.id_exploitation
                JOIN utilisateurs u ON u.id_user = e.id_agriculteur
                LEFT JOIN types_sol t ON t.id_type_sol = p.id_type_sol
                LEFT JOIN cultures c ON c.id_parcelle = p.id_parcelle";
        $where = array();
        $params = array();
        if ($etat === 'actives') {
            $where[] = 'p.date_suppression IS NULL';
        } elseif ($etat === 'supprimees') {
            $where[] = 'p.date_suppression IS NOT NULL';
        }
        if ($userId !== null) {
            $where[] = 'e.id_agriculteur = ?';
            $params[] = (int)$userId;
        }
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY (p.date_suppression IS NOT NULL), p.date_suppression DESC, p.id_parcelle DESC, c.date_semis DESC, c.id_culture DESC';

        $query = self::connection()->prepare($sql);
        $query->execute($params);

        $parcelles = array();
        $cultureController = new CultureController();
        foreach ($query->fetchAll() as $row) {
            $id = (int)$row['id_parcelle'];
            if (!isset($parcelles[$id])) {
                $parcelles[$id] = $this->parcelleToArray($this->rowToParcelle($row)) + array(
                    'owner' => $row['proprietaire'],
                    'ownerEmail' => $row['proprietaire_email'],
                    'cultures' => array()
                );
            }
            if ($row['id_culture'] !== null) {
                $parcelles[$id]['cultures'][] = $cultureController->cultureToArray($cultureController->rowToCulture($row));
            }
        }
        return array_values($parcelles);
    }

    /** READ : une parcelle par son identifiant. @return Parcelle|null */
    public function showParcelle($id)
    {
        $query = self::connection()->prepare(self::SQL_PARCELLE . ' WHERE p.id_parcelle = ?');
        $query->execute(array((int)$id));
        $row = $query->fetch();
        return $row ? $this->rowToParcelle($row) : null;
    }

    /** CREATE : ajoute une parcelle. */
    public function addParcelle(Parcelle $parcelle)
    {
        $this->checkNomUnique($parcelle);

        // Lus avant l'INSERT : ces deux appels peuvent eux-mêmes créer une ligne
        $typeSolId = $this->typeSolId($parcelle->getTypeSol());
        $exploitationId = $this->exploitationId($parcelle->getIdUser());

        $db = self::connection();
        $query = $db->prepare(
            'INSERT INTO parcelles (nom, surface_ha, id_type_sol, localisation, nom_agriculteur, photo, id_exploitation)
             VALUES (:nom, :surface, :sol, :localisation, :agriculteur, :photo, :exploitation)'
        );
        $query->execute(array(
            'nom' => $parcelle->getNom(),
            'surface' => $parcelle->getSurface(),
            'sol' => $typeSolId,
            'localisation' => $parcelle->getLocalisation(),
            'agriculteur' => $parcelle->getNomAgriculteur(),
            'photo' => $parcelle->getPhoto(),
            'exploitation' => $exploitationId
        ));
        $parcelle->setId($db->lastInsertId());
        return $parcelle;
    }

    /** UPDATE : modifie une parcelle. */
    public function updateParcelle(Parcelle $parcelle)
    {
        $this->checkNomUnique($parcelle);

        $query = self::connection()->prepare(
            'UPDATE parcelles SET nom = :nom, surface_ha = :surface, id_type_sol = :sol, localisation = :localisation,
                    nom_agriculteur = :agriculteur, photo = :photo
             WHERE id_parcelle = :id'
        );
        $query->execute(array(
            'nom' => $parcelle->getNom(),
            'surface' => $parcelle->getSurface(),
            'sol' => $this->typeSolId($parcelle->getTypeSol()),
            'localisation' => $parcelle->getLocalisation(),
            'agriculteur' => $parcelle->getNomAgriculteur(),
            'photo' => $parcelle->getPhoto(),
            'id' => $parcelle->getId()
        ));
        return $parcelle;
    }

    /**
     * DELETE (logique) : la parcelle est marquée supprimée avec la date du jour.
     * Rien n'est effacé : ses informations, sa photo et ses cultures restent en base.
     */
    public function deleteParcelle($id)
    {
        $query = self::connection()->prepare(
            'UPDATE parcelles SET date_suppression = NOW() WHERE id_parcelle = ? AND date_suppression IS NULL'
        );
        $query->execute(array((int)$id));
    }

    /** RESTAURATION (administrateur) : la parcelle supprimée redevient active. */
    public function restoreParcelle(Parcelle $parcelle)
    {
        $this->checkNomUnique($parcelle); // pas deux parcelles actives du même nom pour un agriculteur
        $query = self::connection()->prepare('UPDATE parcelles SET date_suppression = NULL WHERE id_parcelle = ?');
        $query->execute(array($parcelle->getId()));
        $parcelle->setDateSuppression(null);
        return $parcelle;
    }

    /** Statistiques du Back Office (parcelles actives + nombre de parcelles supprimées). */
    public function statsParcelles()
    {
        $row = self::connection()->query(
            "SELECT (SELECT COUNT(*) FROM parcelles WHERE date_suppression IS NULL) AS parcelles,
                    (SELECT COALESCE(SUM(surface_ha), 0) FROM parcelles WHERE date_suppression IS NULL) AS surface,
                    (SELECT COUNT(DISTINCT e.id_agriculteur) FROM parcelles p JOIN exploitations e ON e.id_exploitation = p.id_exploitation
                      WHERE p.date_suppression IS NULL) AS agriculteurs,
                    (SELECT COUNT(*) FROM cultures c JOIN parcelles p ON p.id_parcelle = c.id_parcelle
                      WHERE c.statut <> 'Récolté' AND p.date_suppression IS NULL) AS cultures_actives,
                    (SELECT COUNT(*) FROM parcelles WHERE date_suppression IS NOT NULL) AS supprimees"
        )->fetch();
        return array(
            'parcelles' => (int)$row['parcelles'],
            'surface' => (float)$row['surface'],
            'agriculteurs' => (int)$row['agriculteurs'],
            'culturesActives' => (int)$row['cultures_actives'],
            'supprimees' => (int)$row['supprimees']
        );
    }

    /**
     * View Front Office PUBLIQUE (GET /parcelles) : vitrine des parcelles et cultures.
     * Lecture seule : aucun formulaire ni bouton Ajouter / Modifier / Supprimer.
     */
    public function decouvrir()
    {
        $isAdmin = $this->isAdmin(); // la page est ouverte aux visiteurs
        $parcelles = array();
        $supprimees = array();
        $cultures = array();
        $error = null;

        try {
            $parcelles = $this->listParcellesAvecCultures(null, 'actives');
            // Historique des suppressions : visible uniquement par l'administrateur
            if ($isAdmin) {
                $supprimees = $this->listParcellesAvecCultures(null, 'supprimees');
            }
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $error = 'Impossible de charger les parcelles pour le moment.';
        }

        foreach ($parcelles as $i => $p) {
            foreach ($p['cultures'] as $j => $c) {
                $c = $c + $this->avancementCulture($c);
                $parcelles[$i]['cultures'][$j] = $c;
                // Liste à plat des cultures, avec le nom, le lieu et le sol de leur parcelle
                $cultures[] = $c + array('parcelleNom' => $p['nom'], 'parcelleLocalisation' => $p['localisation'], 'parcelleSol' => $p['sol']);
            }
        }

        $this->render('parcelles/overview', array(
            'title' => 'Parcelles & cultures',
            'currentPage' => 'parcelles',
            'extraCss' => array(parcelles_asset('parcelles/css/front.css')),
            'extraJs' => array(parcelles_asset('parcelles/js/front.js')),
            'error' => $error,
            'parcelles' => $parcelles,
            'supprimees' => $supprimees,
            'isAdmin' => $isAdmin,
            'cultures' => $cultures,
            'totalSurface' => array_sum(array_map(function ($p) { return (float)$p['surface']; }, $parcelles)),
        ));
    }

    /**
     * Image 3D d'une culture pour l'espace privé (GET /parcelles/image3d) : vue rapprochée, ou un seul plant (mode=plant).
     * Simple affichage : dessin calculé à partir du nom, du statut et du sol, rien n'est lu ni écrit en base.
     */
    public function image3d()
    {
        $nom = substr(trim((string)(isset($_GET['nom']) ? $_GET['nom'] : '')), 0, 80);
        $statut = isset($_GET['statut']) ? (string)$_GET['statut'] : '';
        $sol = isset($_GET['sol']) && in_array($_GET['sol'], self::TYPES_SOL, true) ? $_GET['sol'] : '';
        $mode = isset($_GET['mode']) && $_GET['mode'] === 'plant' ? 'plant' : 'culture';
        require dirname(__DIR__) . '/Views/front/parcelles/image3d.php'; // image SVG : sans layout
    }

    /** Progression d'une culture entre le semis et la récolte prévue (en % et en jours restants). */
    private function avancementCulture(array $culture)
    {
        $debut = strtotime($culture['dateSemis']);
        $fin = strtotime($culture['dateRecolte']);
        $maintenant = strtotime(date('Y-m-d'));
        if ($culture['statut'] === CultureController::STATUT_RECOLTE) {
            return array('progression' => 100, 'joursRestants' => 0);
        }
        if (!$debut || !$fin || $fin <= $debut) {
            return array('progression' => 0, 'joursRestants' => null);
        }
        $pourcentage = (int)round(($maintenant - $debut) / ($fin - $debut) * 100);
        return array(
            'progression' => max(0, min(100, $pourcentage)),
            'joursRestants' => max(0, (int)round(($fin - $maintenant) / 86400)),
        );
    }

    /**
     * View GET /espace/parcelles, selon le rôle de l'utilisateur :
     *  - agriculteur    : gestion de ses parcelles et cultures ;
     *  - administrateur : registre de toutes les parcelles ;
     *  - conseiller     : consultation seule, dans la page commune des modules.
     */
    public function index(): void
    {
        $user = self::requireUser();
        $role = $user['nom_role'] ?? '';

        if ($role === 'administrateur') {
            $this->admin($user);
            return;
        }
        if ($role !== 'agriculteur') {
            redirect('/espace/module', array('key' => 'parcelles'));
        }

        $this->render('parcelles/index', $this->pagePrivee(
            $user,
            'Mes parcelles',
            array('parcelles'),
            array('land-viewer', 'parcelles')
        ), 'private');
    }

    /** View administrateur : toutes les parcelles, actives puis supprimées. */
    private function admin(array $user): void
    {
        $error = null;
        $parcelles = array();
        $stats = array('parcelles' => 0, 'surface' => 0, 'agriculteurs' => 0, 'culturesActives' => 0, 'supprimees' => 0);

        try {
            $parcelles = $this->listParcellesAvecCultures(null, 'toutes');
            $stats = $this->statsParcelles();
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $error = 'Impossible de charger les parcelles pour le moment.';
        }

        $this->render('parcelles/admin', array(
            'error' => $error,
            'parcelles' => $parcelles,
            'stats' => $stats,
        ) + $this->pagePrivee(
            $user,
            'Parcelles & cultures',
            array('parcelles', 'admin'),
            array('admin', 'admin-parcelles')
        ), 'private');
    }

    /** Variables communes aux pages de l'espace privé (layout du projet + ressources du module). */
    private function pagePrivee(array $user, $title, array $styles, array $scripts)
    {
        $scripts = array_merge(array('parcelles-api', 'parcelles-common'), $scripts);
        return array(
            'user' => $user,
            'modules' => self::availableModules($user),
            'title' => $title,
            'currentPage' => 'parcelles',
            'typesSol' => self::TYPES_SOL,
            'statuts' => CultureController::STATUTS,
            'extraCss' => array_map(function ($css) { return parcelles_asset('parcelles/css/' . $css . '.css'); }, $styles),
            'extraJs' => array_map(function ($js) { return parcelles_asset('parcelles/js/' . $js . '.js'); }, $scripts),
        );
    }

    /** API POST /espace/parcelles/lister */
    public function all()
    {
        return $this->listParcellesAvecCultures($this->currentUserId());
    }
    /** API POST /espace/parcelles/creer */
    public function store()
    {
        $parcelle = new Parcelle(
            $this->input('nom'),
            $this->input('surface'),
            $this->input('sol'),
            $this->input('localisation'),
            $this->input('agriculteur'),
            $this->currentUserId()
        );
        ValidationException::throwIf($this->validerParcelle($parcelle));

        // Photo facultative : enregistrée seulement si les autres champs sont valides.
        $photo = $this->savePhoto();
        $parcelle->setPhoto($photo);
        try {
            $this->addParcelle($parcelle);
        } catch (Exception $exception) {
            PhotoUpload::delete($photo); // pas de fichier orphelin si l'enregistrement échoue
            throw $exception;
        }
        return $this->parcelleToArray($parcelle) + array('cultures' => array());
    }

    /** API POST /espace/parcelles/modifier */
    public function update()
    {
        $parcelle = $this->findManageable($this->inputInt('id'));
        $parcelle->setNom($this->input('nom'));
        $parcelle->setSurface($this->input('surface'));
        $parcelle->setTypeSol($this->input('sol'));
        $parcelle->setLocalisation($this->input('localisation'));
        $parcelle->setNomAgriculteur($this->input('agriculteur'));
        ValidationException::throwIf($this->validerParcelle($parcelle));

        // Photo : remplacée si une nouvelle est envoyée, retirée si demandé, sinon conservée.
        $oldPhoto = $parcelle->getPhoto();
        $newPhoto = $this->savePhoto();
        if ($newPhoto !== null) {
            $parcelle->setPhoto($newPhoto);
        } elseif ($this->input('photoRemove') === '1') {
            $parcelle->setPhoto(null);
        }

        try {
            $this->updateParcelle($parcelle);
        } catch (Exception $exception) {
            PhotoUpload::delete($newPhoto);
            throw $exception;
        }
        if ($oldPhoto !== null && $oldPhoto !== $parcelle->getPhoto()) {
            PhotoUpload::delete($oldPhoto);
        }
        return $this->parcelleToArray($parcelle);
    }

    /** API POST /espace/parcelles/supprimer : suppression logique (l'agriculteur ne peut viser que SES parcelles). */
    public function destroy()
    {
        $parcelle = $this->findManageable($this->inputInt('id'));
        $this->deleteParcelle($parcelle->getId()); // la photo est conservée pour une éventuelle restauration
        return array('id' => (string)$parcelle->getId());
    }

    /** API POST /espace/parcelles/restaurer : réservé à l'administrateur. */
    public function restore()
    {
        if (!$this->isAdmin()) {
            throw new RuntimeException('Accès réservé aux administrateurs.');
        }
        $id = $this->inputInt('id');
        $parcelle = $id > 0 ? $this->showParcelle($id) : null;
        if ($parcelle === null) {
            throw new RuntimeException('Parcelle introuvable.');
        }
        if ($parcelle->getDateSuppression() === null) {
            throw new RuntimeException("Cette parcelle n'est pas supprimée.");
        }
        return $this->parcelleToArray($this->restoreParcelle($parcelle));
    }

    /* =====================================================================
     *  Contrôle de saisie (côté serveur)
     * ===================================================================== */

    /** @return array champ => message d'erreur (vide si tout est valide) */
    public function validerParcelle(Parcelle $parcelle)
    {
        $errors = array();
        $nom = $parcelle->getNom();
        $surface = $parcelle->getSurface();
        $agriculteur = $parcelle->getNomAgriculteur();

        $nomLength = mb_strlen($nom, 'UTF-8');
        if ($nomLength === 0) {
            $errors['nom'] = 'Le nom de la parcelle est obligatoire.';
        } elseif ($nomLength < 2 || $nomLength > 100) {
            $errors['nom'] = 'Le nom doit contenir entre 2 et 100 caractères.';
        } elseif (!preg_match("/^[\\p{L}\\p{N}][\\p{L}\\p{N} '’.\\-]*$/u", $nom)) {
            $errors['nom'] = 'Le nom ne peut contenir que des lettres, chiffres, espaces, apostrophes, points et tirets.';
        }

        if ($surface <= 0) {
            $errors['surface'] = 'La surface doit être un nombre supérieur à 0.';
        } elseif ($surface > self::SURFACE_MAX) {
            $errors['surface'] = 'La surface ne peut pas dépasser ' . self::SURFACE_MAX . ' ha.';
        }

        if (!in_array($parcelle->getTypeSol(), self::TYPES_SOL, true)) {
            $errors['sol'] = 'Sélectionnez un type de sol valide.';
        }

        $locLength = mb_strlen($parcelle->getLocalisation(), 'UTF-8');
        if ($locLength < 3 || $locLength > self::LOCALISATION_MAX) {
            $errors['localisation'] = 'La localisation doit contenir entre 3 et ' . self::LOCALISATION_MAX . ' caractères.';
        }

        $agriLength = mb_strlen($agriculteur, 'UTF-8');
        if ($agriLength < 2 || $agriLength > 100) {
            $errors['agriculteur'] = "Le nom de l'agriculteur doit contenir entre 2 et 100 caractères.";
        } elseif (!preg_match("/^[\\p{L}][\\p{L} '’.\\-]*$/u", $agriculteur)) {
            $errors['agriculteur'] = "Le nom de l'agriculteur ne peut contenir que des lettres, espaces, apostrophes et tirets.";
        }

        return $errors;
    }

    /** Règle métier : un agriculteur ne peut pas avoir deux parcelles portant le même nom. */
    private function checkNomUnique(Parcelle $parcelle)
    {
        $sql = 'SELECT 1 FROM parcelles p JOIN exploitations e ON e.id_exploitation = p.id_exploitation
                WHERE p.date_suppression IS NULL AND LOWER(TRIM(p.nom)) = LOWER(TRIM(?)) AND e.id_agriculteur = ?';
        $params = array($parcelle->getNom(), $parcelle->getIdUser());
        if ($parcelle->getId() !== null) {
            $sql .= ' AND p.id_parcelle <> ?';
            $params[] = $parcelle->getId();
        }
        $query = self::connection()->prepare($sql . ' LIMIT 1');
        $query->execute($params);
        if ($query->fetchColumn()) {
            throw new ValidationException(array(
                'nom' => 'Vous avez déjà une parcelle nommée « ' . $parcelle->getNom() . ' ».'
            ));
        }
    }

    /* =====================================================================
     *  Outils internes
     * ===================================================================== */

    /** Identifiant du type de sol dans la table types_sol (créé s'il n'y figure pas encore). */
    private function typeSolId($nom)
    {
        $db = self::connection();
        $query = $db->prepare('SELECT id_type_sol FROM types_sol WHERE nom = ?');
        $query->execute(array($nom));
        $id = $query->fetchColumn();
        if ($id === false) {
            $db->prepare('INSERT INTO types_sol (nom) VALUES (?)')->execute(array($nom));
            $id = $db->lastInsertId();
        }
        return (int)$id;
    }

    /** Exploitation de l'agriculteur ; créée automatiquement à sa première parcelle. */
    private function exploitationId($userId)
    {
        $db = self::connection();
        $query = $db->prepare('SELECT id_exploitation FROM exploitations WHERE id_agriculteur = ? ORDER BY id_exploitation LIMIT 1');
        $query->execute(array((int)$userId));
        $id = $query->fetchColumn();
        if ($id === false) {
            $query = $db->prepare(
                "INSERT INTO exploitations (nom, id_agriculteur)
                 SELECT CONCAT('Exploitation de ', u.nom), a.id_user
                 FROM agriculteurs a JOIN utilisateurs u ON u.id_user = a.id_user
                 WHERE a.id_user = ?"
            );
            $query->execute(array((int)$userId));
            if ($query->rowCount() === 0) {
                throw new RuntimeException('Seul un agriculteur peut posséder une parcelle.');
            }
            $id = $db->lastInsertId();
        }
        return (int)$id;
    }

    /** Construit un objet Parcelle (Model) à partir d'une ligne SQL. */
    private function rowToParcelle(array $row)
    {
        return new Parcelle(
            $row['nom'],
            $row['surface_ha'],
            $row['type_sol'],
            $row['localisation'],
            $row['nom_exploitant'],
            $row['id_user'],
            $row['id_parcelle'],
            isset($row['photo']) ? $row['photo'] : null,
            isset($row['date_suppression']) ? $row['date_suppression'] : null
        );
    }

    /** Données envoyées à la View / au JavaScript (JSON). */
    private function parcelleToArray(Parcelle $parcelle)
    {
        return array(
            'id' => $parcelle->getId() === null ? null : (string)$parcelle->getId(),
            'nom' => $parcelle->getNom(),
            'surface' => $parcelle->getSurface(),
            'sol' => $parcelle->getTypeSol(),
            'localisation' => $parcelle->getLocalisation(),
            'agriculteur' => $parcelle->getNomAgriculteur(),
            'photo' => parcelles_photo_url($parcelle->getPhoto()),
            'ownerId' => $parcelle->getIdUser() === null ? null : (string)$parcelle->getIdUser(),
            'supprimee' => $parcelle->getDateSuppression() !== null,
            'dateSuppression' => $parcelle->getDateSuppression()
        );
    }

    /** Enregistre la photo envoyée (champ "photo", data URL) ; null si aucune photo. */
    private function savePhoto()
    {
        $dataUrl = $this->inputRaw('photo');
        if ($dataUrl === '') {
            return null;
        }
        return PhotoUpload::saveDataUrl($dataUrl, 'parcelles', 'photo');
    }

    /** Charge la parcelle et vérifie que l'utilisateur a le droit de la modifier. */
    private function findManageable($id)
    {
        $parcelle = $id > 0 ? $this->showParcelle($id) : null;
        if ($parcelle === null || $parcelle->getDateSuppression() !== null) {
            throw new RuntimeException('Parcelle introuvable.'); // une parcelle supprimée ne se modifie plus
        }
        if (!$this->canManage($parcelle->getIdUser())) {
            throw new RuntimeException('Accès refusé : cette parcelle ne vous appartient pas.');
        }
        return $parcelle;
    }
}
