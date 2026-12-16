<?php

/**
 * CONTROLLER : ParcelleController.
 * Contient les opérations CRUD (Create, Read, Update, Delete) sur la table `parcelle`
 * et fait le lien entre le Model (Parcelle) et les Views (Views/parcelles/).
 *
 *  - Front Office (route=parcelles)       : l'agriculteur gère SES parcelles.
 *  - Back Office  (route=admin-parcelles) : l'administrateur gère TOUTES les parcelles.
 *
 * Suppression LOGIQUE (soft delete) : supprimer une parcelle renseigne `date_suppression`.
 * La ligne, sa photo et ses cultures restent en base ; seules les parcelles actives
 * (date_suppression IS NULL) apparaissent dans les listes. L'administrateur voit l'historique
 * et peut restaurer une parcelle.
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

    /** READ : liste des parcelles ACTIVES (null = toutes, sinon celles de l'utilisateur). */
    public function listParcelles($userId = null)
    {
        $sql = 'SELECT * FROM parcelle WHERE date_suppression IS NULL';
        $params = array();
        if ($userId !== null) {
            $sql .= ' AND id_user = ?';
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

    /**
     * READ : parcelles avec leurs cultures et leur propriétaire (jointure).
     * $etat : 'actives' (par défaut), 'supprimees' (historique) ou 'toutes' (actives puis supprimées).
     */
    public function listParcellesAvecCultures($userId = null, $etat = 'actives')
    {
        $sql = 'SELECT p.*, u.nom AS proprietaire, u.email AS proprietaire_email,
                       c.id_culture, c.nom_culture, c.date_semis, c.date_recolte_prevue, c.statut
                FROM parcelle p
                LEFT JOIN utilisateur u ON u.id_user = p.id_user
                LEFT JOIN culture c ON c.id_parcelle = p.id_parcelle';
        $where = array();
        $params = array();
        if ($etat === 'actives') {
            $where[] = 'p.date_suppression IS NULL';
        } elseif ($etat === 'supprimees') {
            $where[] = 'p.date_suppression IS NOT NULL';
        }
        if ($userId !== null) {
            $where[] = 'p.id_user = ?';
            $params[] = (int)$userId;
        }
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY (p.date_suppression IS NOT NULL), p.date_suppression DESC, p.id_parcelle DESC, c.date_semis DESC, c.id_culture DESC';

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

    /**
     * DELETE (logique) : la parcelle est marquée supprimée avec la date du jour.
     * Rien n'est effacé : ses informations, sa photo et ses cultures restent en base.
     */
    public function deleteParcelle($id)
    {
        $query = config::getConnexion()->prepare(
            'UPDATE parcelle SET date_suppression = NOW() WHERE id_parcelle = ? AND date_suppression IS NULL'
        );
        $query->execute(array((int)$id));
    }

    /** RESTAURATION (administrateur) : la parcelle supprimée redevient active. */
    public function restoreParcelle(Parcelle $parcelle)
    {
        $this->checkNomUnique($parcelle); // pas deux parcelles actives du même nom pour un agriculteur
        $query = config::getConnexion()->prepare('UPDATE parcelle SET date_suppression = NULL WHERE id_parcelle = ?');
        $query->execute(array($parcelle->getId()));
        $parcelle->setDateSuppression(null);
        return $parcelle;
    }

    /** Statistiques du Back Office (parcelles actives + nombre de parcelles supprimées). */
    public function statsParcelles()
    {
        $row = config::getConnexion()->query(
            "SELECT (SELECT COUNT(*) FROM parcelle WHERE date_suppression IS NULL) AS parcelles,
                    (SELECT COALESCE(SUM(surface_ha), 0) FROM parcelle WHERE date_suppression IS NULL) AS surface,
                    (SELECT COUNT(DISTINCT id_user) FROM parcelle WHERE id_user IS NOT NULL AND date_suppression IS NULL) AS agriculteurs,
                    (SELECT COUNT(*) FROM culture c JOIN parcelle p ON p.id_parcelle = c.id_parcelle
                      WHERE c.statut <> 'Récolté' AND p.date_suppression IS NULL) AS cultures_actives,
                    (SELECT COUNT(*) FROM parcelle WHERE date_suppression IS NOT NULL) AS supprimees"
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
     * View Front Office PUBLIQUE (route=nos-parcelles) : vitrine des parcelles et cultures.
     * Lecture seule : aucun formulaire ni bouton Ajouter / Modifier / Supprimer.
     */
    public function decouvrir()
    {
        $user = current_user(); // facultatif : la page est ouverte aux visiteurs
        $isAdmin = $user !== null && $user['role'] === 'administrateur';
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
        } catch (RuntimeException $exception) {
            $error = 'Impossible de charger les parcelles pour le moment.';
        }

        foreach ($parcelles as $i => $p) {
            // Photo absente du disque => on affiche une illustration à la place
            if ($p['photo'] !== null && !is_file(APP_ROOT . '/public/' . $p['photo'])) {
                $parcelles[$i]['photo'] = null;
            }
            foreach ($p['cultures'] as $j => $c) {
                $c = $c + $this->avancementCulture($c);
                $parcelles[$i]['cultures'][$j] = $c;
                // Liste à plat des cultures, avec le nom, le lieu et le sol de leur parcelle
                $cultures[] = $c + array('parcelleNom' => $p['nom'], 'parcelleLocalisation' => $p['localisation'], 'parcelleSol' => $p['sol']);
            }
        }

        $this->render('parcelles/front.php', array(
            'user' => $user,
            'initial' => $user ? mb_strtoupper(mb_substr($user['nom'], 0, 1, 'UTF-8'), 'UTF-8') : null,
            'error' => $error,
            'parcelles' => $parcelles,
            'supprimees' => $supprimees,
            'isAdmin' => $isAdmin,
            'cultures' => $cultures,
            'totalSurface' => array_sum(array_map(function ($p) { return (float)$p['surface']; }, $parcelles)),
        ));
    }

    /**
     * Image 3D d'une culture pour le Back Office (route culture-3d) : vue rapprochée, ou un seul plant (mode=plant).
     * Simple affichage : dessin calculé à partir du nom, du statut et du sol, rien n'est lu ni écrit en base.
     */
    public function image3d()
    {
        $nom = substr(trim((string)(isset($_GET['nom']) ? $_GET['nom'] : '')), 0, 80);
        $statut = isset($_GET['statut']) ? (string)$_GET['statut'] : '';
        $sol = isset($_GET['sol']) && in_array($_GET['sol'], self::TYPES_SOL, true) ? $_GET['sol'] : '';
        $mode = isset($_GET['mode']) && $_GET['mode'] === 'plant' ? 'plant' : 'culture';
        $this->render('parcelles/image3d.php', array('nom' => $nom, 'statut' => $statut, 'sol' => $sol, 'mode' => $mode));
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
        $stats = array('parcelles' => 0, 'surface' => 0, 'agriculteurs' => 0, 'culturesActives' => 0, 'supprimees' => 0);

        try {
            $parcelles = $this->listParcellesAvecCultures(null, 'toutes'); // actives + supprimées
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

    /** API parcelles.delete : suppression logique (l'agriculteur ne peut viser que SES parcelles). */
    public function destroy()
    {
        $parcelle = $this->findManageable($this->inputInt('id'));
        $this->deleteParcelle($parcelle->getId()); // la photo est conservée pour une éventuelle restauration
        return array('id' => (string)$parcelle->getId());
    }

    /** API parcelles.restore : réservé à l'administrateur. */
    public function restore()
    {
        $this->requireAdmin();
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
        $sql = 'SELECT 1 FROM parcelle WHERE date_suppression IS NULL AND LOWER(TRIM(nom)) = LOWER(TRIM(?))';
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
            'photo' => $parcelle->getPhoto(),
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
