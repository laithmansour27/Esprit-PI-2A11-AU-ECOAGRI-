<?php

/**
 * CONTROLLER : ParcelleController.
 * Contient les opérations CRUD (Create, Read, Update, Delete) sur la table `parcelle`
 * et fait le lien entre le Model (Parcelle) et les Views (Views/parcelles/).
 *
 *  - Front Office (route=parcelles)       : l'agriculteur gère SES parcelles.
 *  - Back Office  (route=admin-parcelles) : l'administrateur gère TOUTES les parcelles.
 */
class ParcelleController extends Controller
{
    const TYPES_SOL = array(
        'Argileux', 'Argilo-calcaire', 'Argilo-limoneux', 'Argilo-sableux',
        'Caillouteux', 'Calcaire', 'Humifère', 'Limoneux', 'Limono-sableux',
        'Sableux', 'Sablo-limoneux', 'Salin', 'Tourbeux'
    );
    const SURFACE_MAX = 10000; // hectares

    /* =====================================================================
     *  CRUD
     * ===================================================================== */

    /** READ : liste des parcelles (null = toutes, sinon celles de l'utilisateur). */
    public function listParcelles($userId = null)
    {
        $sql = 'SELECT * FROM parcelle';
        $params = array();
        if ($userId !== null) {
            $sql .= ' WHERE id_user = ?';
            $params[] = (int)$userId;
        }
        $query = config::getConnexion()->prepare($sql . ' ORDER BY id_parcelle');
        $query->execute($params);

        $list = array();
        foreach ($query->fetchAll() as $row) {
            $list[] = $this->parcelleToArray($this->rowToParcelle($row));
        }
        return $list;
    }

    /** READ : parcelles avec leurs cultures et leur propriétaire (jointure). */
    public function listParcellesAvecCultures($userId = null)
    {
        $sql = 'SELECT p.*, u.nom AS proprietaire, u.email AS proprietaire_email,
                       c.id_culture, c.nom_culture, c.date_semis, c.date_recolte_prevue, c.statut
                FROM parcelle p
                LEFT JOIN utilisateur u ON u.id_user = p.id_user
                LEFT JOIN culture c ON c.id_parcelle = p.id_parcelle';
        $params = array();
        if ($userId !== null) {
            $sql .= ' WHERE p.id_user = ?';
            $params[] = (int)$userId;
        }
        $sql .= ' ORDER BY p.id_parcelle DESC, c.date_semis DESC, c.id_culture DESC';

        $query = config::getConnexion()->prepare($sql);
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
        $query = config::getConnexion()->prepare('SELECT * FROM parcelle WHERE id_parcelle = ?');
        $query->execute(array((int)$id));
        $row = $query->fetch();
        return $row ? $this->rowToParcelle($row) : null;
    }

    /** CREATE : ajoute une parcelle. */
    public function addParcelle(Parcelle $parcelle)
    {
        $this->checkNomUnique($parcelle);

        $db = config::getConnexion();
        $query = $db->prepare(
            'INSERT INTO parcelle (nom, surface_ha, type_sol, localisation, nom_agriculteur, photo, id_user)
             VALUES (:nom, :surface, :sol, :localisation, :agriculteur, :photo, :idUser)'
        );
        $query->execute(array(
            'nom' => $parcelle->getNom(),
            'surface' => $parcelle->getSurface(),
            'sol' => $parcelle->getTypeSol(),
            'localisation' => $parcelle->getLocalisation(),
            'agriculteur' => $parcelle->getNomAgriculteur(),
            'photo' => $parcelle->getPhoto(),
            'idUser' => $parcelle->getIdUser()
        ));
        $parcelle->setId($db->lastInsertId());
        return $parcelle;
    }

    /** UPDATE : modifie une parcelle. */
    public function updateParcelle(Parcelle $parcelle)
    {
        $this->checkNomUnique($parcelle);

        $query = config::getConnexion()->prepare(
            'UPDATE parcelle SET nom = :nom, surface_ha = :surface, type_sol = :sol, localisation = :localisation,
                    nom_agriculteur = :agriculteur, photo = :photo
             WHERE id_parcelle = :id'
        );
        $query->execute(array(
            'nom' => $parcelle->getNom(),
            'surface' => $parcelle->getSurface(),
            'sol' => $parcelle->getTypeSol(),
            'localisation' => $parcelle->getLocalisation(),
            'agriculteur' => $parcelle->getNomAgriculteur(),
            'photo' => $parcelle->getPhoto(),
            'id' => $parcelle->getId()
        ));
        return $parcelle;
    }

    /** DELETE : supprime une parcelle (refusé si elle a des cultures en cours). */
    public function deleteParcelle($id)
    {
        $actives = (new CultureController())->countCulturesActives($id);
        if ($actives > 0) {
            throw new ValidationException(
                array('parcelle' => 'Suppression impossible'),
                'Cette parcelle a encore ' . $actives . ' culture(s) en cours. Récoltez-la ou supprimez la culture avant de supprimer la parcelle.'
            );
        }
        $query = config::getConnexion()->prepare('DELETE FROM parcelle WHERE id_parcelle = ?');
        $query->execute(array((int)$id));
    }

    /** Statistiques du Back Office. */
    public function statsParcelles()
    {
        $row = config::getConnexion()->query(
            "SELECT (SELECT COUNT(*) FROM parcelle) AS parcelles,
                    (SELECT COALESCE(SUM(surface_ha), 0) FROM parcelle) AS surface,
                    (SELECT COUNT(DISTINCT id_user) FROM parcelle WHERE id_user IS NOT NULL) AS agriculteurs,
                    (SELECT COUNT(*) FROM culture WHERE statut <> 'Récolté') AS cultures_actives"
        )->fetch();
        return array(
            'parcelles' => (int)$row['parcelles'],
            'surface' => (float)$row['surface'],
            'agriculteurs' => (int)$row['agriculteurs'],
            'culturesActives' => (int)$row['cultures_actives']
        );
    }

    /** View Front Office. */
    public function index()
    {
        $user = $this->requireLogin();
        $this->render('parcelles/parcelles.php', array(
            'user' => $user,
            'isAdmin' => $user['role'] === 'administrateur',
            'typesSol' => self::TYPES_SOL,
            'statuts' => CultureController::STATUTS,
        ));
    }

    /** View Back Office (administrateur uniquement). */
    public function admin()
    {
        $user = require_role(array('administrateur'));
        $error = null;
        $parcelles = array();
        $stats = array('parcelles' => 0, 'surface' => 0, 'agriculteurs' => 0, 'culturesActives' => 0);

        try {
            $parcelles = $this->listParcellesAvecCultures();
            $stats = $this->statsParcelles();
        } catch (RuntimeException $exception) {
            $error = $exception->getMessage();
        }

        $this->render('parcelles/admin.php', array(
            'user' => $user,
            'error' => $error,
            'parcelles' => $parcelles,
            'stats' => $stats,
            'typesSol' => self::TYPES_SOL,
            'statuts' => CultureController::STATUTS,
        ));
    }

    /** API parcelles.list */
    public function all()
    {
        return $this->listParcellesAvecCultures($this->currentUserId());
    }
    /** API parcelles.create */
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

    /** API parcelles.update */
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

    /** API parcelles.delete */
    public function destroy()
    {
        $parcelle = $this->findManageable($this->inputInt('id'));
        $this->deleteParcelle($parcelle->getId());
        PhotoUpload::delete($parcelle->getPhoto());
        return array('id' => (string)$parcelle->getId());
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
        if ($locLength < 3 || $locLength > 255) {
            $errors['localisation'] = 'La localisation doit contenir entre 3 et 255 caractères.';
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
        $sql = 'SELECT 1 FROM parcelle WHERE LOWER(TRIM(nom)) = LOWER(TRIM(?))';
        $params = array($parcelle->getNom());
        if ($parcelle->getIdUser() === null) {
            $sql .= ' AND id_user IS NULL';
        } else {
            $sql .= ' AND id_user = ?';
            $params[] = $parcelle->getIdUser();
        }
        if ($parcelle->getId() !== null) {
            $sql .= ' AND id_parcelle <> ?';
            $params[] = $parcelle->getId();
        }
        $query = config::getConnexion()->prepare($sql . ' LIMIT 1');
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

    /** Construit un objet Parcelle (Model) à partir d'une ligne SQL. */
    private function rowToParcelle(array $row)
    {
        return new Parcelle(
            $row['nom'],
            $row['surface_ha'],
            $row['type_sol'],
            $row['localisation'],
            $row['nom_agriculteur'],
            $row['id_user'],
            $row['id_parcelle'],
            isset($row['photo']) ? $row['photo'] : null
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
            'photo' => $parcelle->getPhoto(),
            'ownerId' => $parcelle->getIdUser() === null ? null : (string)$parcelle->getIdUser()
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
        if ($parcelle === null) {
            throw new RuntimeException('Parcelle introuvable.');
        }
        if (!$this->canManage($parcelle->getIdUser())) {
            throw new RuntimeException('Accès refusé : cette parcelle ne vous appartient pas.');
        }
        return $parcelle;
    }
}
