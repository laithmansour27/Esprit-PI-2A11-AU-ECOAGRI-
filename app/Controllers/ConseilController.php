<?php
declare(strict_types=1);

/**
 * Module « Conseils & alertes ».
 * - Front Office  : /conseils...        (fil public, publier, répondre, aimer, notifications, chatbot)
 * - Back Office   : /espace/conseils... (CRUD, réponses, modération) réservé conseiller / administrateur
 * La logique SQL reste dans les classes PublicationC, ReponseC, AimeC et NotificationC (app/Models).
 */
class ConseilController extends GeneralController
{
    private const FRONT_CSS = ['css/conseils.css', 'css/conseils-front.css'];
    private const FRONT_JS = ['js/theme.js', 'js/conseils.js', 'js/front-extras.js', 'js/chatbot.js'];

    /* =====================================================
       UTILITAIRES
    ===================================================== */

    private function normaliser(array $u): array
    {
        return [
            'id_user'  => (int) $u['id_user'],
            'nom'      => (string) ($u['nom'] ?? 'Utilisateur'),
            'nom_role' => (string) ($u['nom_role'] ?? ''),
        ];
    }

    /** Nom affiché : « Conseiller » pour un conseiller/administrateur, sinon le nom de l'utilisateur. */
    private function nomAffiche(array $user): string
    {
        return in_array($user['nom_role'], ['conseiller', 'administrateur'], true) ? 'Conseiller' : $user['nom'];
    }

    /** Prévient les conseillers/administrateurs d'une nouvelle publication (ou d'une publication à modérer). */
    private function notifierNouvellePublication(array $user, string $titre, string $statut): void
    {
        $nc = new NotificationC();
        $court = mb_strimwidth($titre, 0, 40, '…');

        if ($statut === 'en_attente') {
            $nc->notifierGestionnaires(
                '⚠ Publication à modérer : « ' . $court . ' » (par ' . $user['nom'] . ').',
                '/espace/conseils/moderation',
                [$user['id_user']]
            );
            return;
        }
        $nc->notifierGestionnaires($user['nom'] . ' a publié « ' . $court . ' ».', '/espace/conseils', [$user['id_user']]);
    }

    /** Prévient les conseillers/administrateurs d'une nouvelle réponse (ou d'une réponse à modérer). */
    private function notifierNouvelleReponse(array $user, array $pub, int $idParent, string $statut): void
    {
        $nc = new NotificationC();
        $court = mb_strimwidth((string) $pub['titre'], 0, 40, '…');

        if ($statut === 'en_attente') {
            $nc->notifierGestionnaires(
                '⚠ Réponse à modérer sur « ' . $court . ' » (par ' . $user['nom'] . ').',
                '/espace/conseils/moderation',
                [$user['id_user']]
            );
            return;
        }

        // ceux qui ont deja une notification "a repondu a votre publication / reponse"
        $dejaPrevenus = [$user['id_user'], (int) $pub['id_user']];
        if ($idParent > 0) {
            $parent = (new ReponseC())->getReponse($idParent);
            if ($parent) {
                $dejaPrevenus[] = (int) $parent['id_user'];
            }
        }
        $nc->notifierGestionnaires(
            $user['nom'] . ' a répondu à « ' . $court . ' ».',
            '/espace/conseils/reponses?id=' . (int) $pub['id_publication'],
            $dejaPrevenus
        );
    }

    /** Utilisateur connecté (ou null pour un visiteur). */
    private function membre(): ?array
    {
        $u = self::authUser();
        return $u === null ? null : $this->normaliser($u);
    }

    private function exigerMembre(): array
    {
        return $this->normaliser(self::requireUser());
    }

    private function gestionnaire(): array
    {
        return $this->normaliser(self::requireRole(['conseiller', 'administrateur']));
    }

    /** Le fil et les détails sont publics ; les actions de gestion restent privées. */
    private function front(string $view, array $data, string $title): void
    {
        $publicPage = in_array($view, ['feed', 'detail'], true);
        $user = $publicPage ? $this->membre() : $this->exigerMembre();

        $viewData = $data + [
            'user' => $user,
            'modules' => $user ? self::availableModules($user) : [],
            'title' => $title,
            'currentPage' => 'conseils',
            'extraCss' => self::FRONT_CSS,
            'extraJs' => self::FRONT_JS,
        ];

        $this->render(($publicPage ? 'conseils/' : '../front/conseils/') . $view, $viewData, $publicPage ? 'front' : 'private');
    }

    private function back(string $view, array $data, string $title, array $user, string $page = 'conseils'): void
    {
        $this->render('conseils/' . $view, $data + [
            'user' => $user,
            'modules' => self::availableModules($user),
            'title' => $title,
            'currentPage' => $page,
            'extraCss' => ['css/conseils.css'],
            'extraJs' => ['js/theme.js', 'js/conseils.js', 'js/chatbot.js'],
        ], 'private');
    }

    private function aller(string $path, array $params = [], string $hash = ''): void
    {
        header('Location: ' . route_url($path, $params) . $hash);
        exit;
    }

    private function json(array $data, int $code = 200): void
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /* =====================================================
       FRONT OFFICE
    ===================================================== */

    /** GET /conseils : présentation publique du module */
    public function feed(): void
    {
        $user = $this->membre();
        $this->render('conseils/overview', [
            'user' => $user,
            'modules' => $user ? self::availableModules($user) : [],
            'title' => 'Conseils & alertes',
            'currentPage' => 'conseils',
            'extraCss' => array_merge(self::FRONT_CSS, ['css/module-overview.css']),
            'publicOverview' => [
                'eyebrow' => 'La communauté ECOAGRI',
                'icon' => '☀',
                'title' => 'Conseils & alertes',
                'lead' => 'Retrouvez les conseils des agriculteurs et les alertes partagées par la communauté, région par région.',
                'contentAnchor' => $user ? url('/espace/conseils/fil') : url('/connexion'),
                'contentLabel' => $user ? 'Consulter le fil complet' : 'Se connecter pour consulter le fil',
                'contentExternal' => true,
                'sectionTitle' => 'Des informations utiles, partagées sur le terrain.',
                'features' => [
                    ['title' => 'Conseils de terrain', 'text' => 'Parcourez des pratiques et retours d’expérience agricoles.'],
                    ['title' => 'Alertes régionales', 'text' => 'Repérez rapidement les alertes publiées pour les différentes régions.'],
                    ['title' => 'Échange communautaire', 'text' => 'Connectez-vous pour publier, aimer et répondre aux publications.'],
                ],
            ],
        ], 'front');
    }

    /** GET /espace/conseils/fil : fil de la communauté dans le layout privé */
    public function privateFeed(): void
    {
        $user = $this->exigerMembre();
        $type = $this->feedType();

        $this->render('../front/conseils/feed', $this->feedData($type) + [
            'user' => $user,
            'modules' => self::availableModules($user),
            'title' => 'Conseils & alertes',
            'currentPage' => 'conseils',
            'extraCss' => self::FRONT_CSS,
            'extraJs' => self::FRONT_JS,
            'isBackOfficeFeed' => true,
        ], 'private');
    }

    private function feedType(): string
    {
        $type = $_GET['type'] ?? 'tous';
        if (!in_array($type, ['tous', 'conseil', 'alerte'], true)) {
            $type = 'tous';
        }

        return $type;
    }

    private function feedData(string $type): array
    {
        $pc = new PublicationC();
        $rc = new ReponseC();
        $ac = new AimeC();

        $visible = static fn(array $p): bool => $p['etat'] === 'publie' && $p['statut'] === 'approuve';

        $publications = array_values(array_filter($pc->listePublication('', 'date', $type)->fetchAll(), $visible));
        $toutes = array_values(array_filter($pc->listePublication('', 'date', 'tous')->fetchAll(), $visible));
        $nbConseils = count(array_filter($toutes, static fn($p) => $p['type'] === 'conseil'));
        $nbAlertes = count($toutes) - $nbConseils;

        $liste = $toutes;
        usort($liste, static fn($a, $b) => strcmp($b['date_publication'], $a['date_publication']) ?: ($b['id_publication'] <=> $a['id_publication']));
        $dernieresAlertes = array_slice(array_values(array_filter($liste, static fn($p) => $p['type'] === 'alerte')), 0, 3);
        $listeConseils = array_values(array_filter($liste, static fn($p) => $p['type'] === 'conseil'));
        $conseilDuJour = count($listeConseils) ? $listeConseils[(int) date('z') % count($listeConseils)] : null;

        return compact('type', 'pc', 'rc', 'ac', 'publications', 'nbConseils', 'nbAlertes', 'liste', 'dernieresAlertes', 'conseilDuJour');
    }

    /** GET /conseils/detail?id= */
    public function detail(): void
    {
        $id = (int) ($_GET['id'] ?? 0);
        $p = (new PublicationC())->getPublication($id);

        if (!$p || $p['etat'] !== 'publie' || $p['statut'] !== 'approuve') {
            $this->aller('/conseils');
        }

        $rc = new ReponseC();
        $ac = new AimeC();
        $reponses = $rc->listeReponse($id, true);

        $this->front('detail', compact('p', 'reponses', 'ac'), (string) $p['titre']);
    }

    /** POST /conseils/publier */
    public function publier(): void
    {
        $this->enregistrerPublication('/conseils');
    }

    /** POST /espace/conseils/publier */
    public function publierBackOffice(): void
    {
        $this->enregistrerPublication('/espace/conseils/fil');
    }

    private function enregistrerPublication(string $destination): void
    {
        $user = $this->exigerMembre();
        self::csrf();

        $_POST['niveau'] = 'info';
        $_POST['etat'] = 'publie';
        $_POST['date_publication'] = date('Y-m-d');

        $erreur = validerPublicationPHP($_POST);
        if ($erreur !== '') {
            $this->aller($destination, ['erreur' => $erreur], '#composer');
        }

        $titre = trim($_POST['titre']);
        $contenu = trim($_POST['contenu']);
        $region = trim($_POST['region']);

        $decision = moderer($titre, $contenu, $region, $user['nom']);
        $this->notifierNouvellePublication($user, $titre, $decision['statut']);

        (new PublicationC())->addPublication(new Publication(
            $_POST['type'], $titre, $contenu, 'info', $region, date('Y-m-d'), 'publie',
            $user['id_user'], null, $this->nomAffiche($user), $decision['statut'], $decision['motif']
        ));

        if ($decision['statut'] === 'en_attente') {
            self::flash('attente', "Votre publication contient des termes inappropriés : elle est en attente de validation par l'administrateur.");
        } else {
            self::flash('ok', 'Votre publication est en ligne. Merci !');
        }
        $this->aller($destination);
    }

    /** GET|POST /conseils/modifier : le propriétaire modifie sa publication */
    public function modifier(): void
    {
        $this->modifierVers('/conseils', '/conseils/modifier');
    }

    /** GET|POST /espace/conseils/fil/modifier */
    public function modifierBackOffice(): void
    {
        $this->modifierVers('/espace/conseils/fil', '/espace/conseils/fil/modifier');
    }

    private function modifierVers(string $destination, string $formAction): void
    {
        $user = $this->exigerMembre();
        $id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        $pc = new PublicationC();
        $p = $pc->getPublication($id);

        if (!$p || (int) $p['id_user'] !== $user['id_user']) {
            $this->aller($destination);
        }

        $erreur = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            self::csrf();
            $_POST['niveau'] = $p['niveau'];
            $_POST['etat'] = 'publie';
            $_POST['date_publication'] = date('Y-m-d');

            $erreur = validerPublicationPHP($_POST);
            if ($erreur === '') {
                $titre = trim($_POST['titre']);
                $contenu = trim($_POST['contenu']);
                $region = trim($_POST['region']);
                $decision = moderer($titre, $contenu, $region);
                $pc->modifierPublic($id, $_POST['type'], $titre, $contenu, $region, $decision['statut'], $decision['motif']);

                if ($decision['statut'] === 'en_attente') {
                    self::flash('attente', "Votre publication contient des termes inappropriés : elle est en attente de validation par l'administrateur.");
                } else {
                    self::flash('ok', 'Votre publication a été modifiée.');
                }
                $this->aller($destination);
            }

            foreach (['titre', 'type', 'region', 'contenu'] as $champ) {
                $p[$champ] = $_POST[$champ] ?? $p[$champ];
            }
        }

        $this->front('modifier', compact('p', 'erreur') + [
            'formAction' => $formAction,
            'backUrl' => $destination,
        ], 'Modifier ma publication');
    }

    /** POST /conseils/supprimer : supprime sa propre publication ou réponse */
    public function supprimer(): void
    {
        $this->supprimerVers('/conseils');
    }

    /** POST /espace/conseils/fil/supprimer */
    public function supprimerBackOffice(): void
    {
        $this->supprimerVers('/espace/conseils/fil');
    }

    private function supprimerVers(string $destination): void
    {
        $user = $this->exigerMembre();
        self::csrf();

        $type = $_POST['type'] ?? '';
        $id = (int) ($_POST['id'] ?? 0);

        if ($type === 'publication') {
            $p = (new PublicationC())->getPublication($id);
            if ($p && (int) $p['id_user'] === $user['id_user']) {
                (new PublicationC())->deletePublication($id);
            }
        } elseif ($type === 'reponse') {
            $r = (new ReponseC())->getReponse($id);
            if ($r && (int) $r['id_user'] === $user['id_user']) {
                (new ReponseC())->deleteReponse($id);
            }
        }

        self::flash('ok', 'Supprimé.');
        $this->aller($destination);
    }

    /** POST /conseils/repondre */
    public function repondre(): void
    {
        $user = $this->exigerMembre();
        self::csrf();

        $id = (int) ($_POST['id_publication'] ?? 0);
        $idParent = (int) ($_POST['id_parent'] ?? 0);
        $contenu = trim($_POST['contenu'] ?? '');
        $retourFeed = ($_POST['retour'] ?? '') === 'conseils';

        $retour = function (string $flashType = '', string $message = '') use ($retourFeed, $id): void {
            if ($flashType !== '') {
                self::flash($flashType, $message);
            }
            if ($retourFeed) {
                $this->aller('/conseils', [], '#pub-' . $id);
            }
            $this->aller('/conseils/detail', ['id' => $id]);
        };

        $pc = new PublicationC();
        $p = $pc->getPublication($id);
        if (!$p || $p['etat'] !== 'publie' || $p['statut'] !== 'approuve') {
            $this->aller('/conseils');
        }

        $rc = new ReponseC();

        if ($idParent > 0) {
            $parent = $rc->getReponse($idParent);
            if (!$parent || (int) $parent['id_publication'] !== $id || $parent['statut'] !== 'approuve') {
                $this->aller('/conseils');
            }
            if (!empty($parent['id_parent'])) {
                $idParent = (int) $parent['id_parent'];
            }
        }

        if (mb_strlen($contenu) < 3 || mb_strlen($contenu) > 1000) {
            $retour('attente', 'La réponse doit contenir entre 3 et 1000 caractères.');
        }

        $decision = moderer($contenu, $user['nom']);
        $this->notifierNouvelleReponse($user, $p, $idParent, $decision['statut']);

        $idNouveau = $rc->addReponse(new Reponse(
            $contenu, $id, $user['id_user'], null, $this->nomAffiche($user),
            $decision['statut'], $decision['motif'], $idParent > 0 ? $idParent : null
        ));

        if ($decision['statut'] === 'approuve') {
            (new NotificationC())->nouvelleReponse($rc->getReponse($idNouveau));
            $retour();
        }
        $retour('attente', "Votre réponse contient des termes inappropriés : elle est en attente de validation par l'administrateur.");
    }

    /** POST /conseils/aimer (JSON) */
    public function aimer(): void
    {
        $user = $this->membre();
        if (!$user) {
            $this->json(['erreur' => 'connexion'], 401);
        }
        if (!self::checkCsrf(is_string($_POST['csrf'] ?? null) ? $_POST['csrf'] : null)) {
            $this->json(['erreur' => 'csrf'], 419);
        }

        $cible = $_POST['cible'] ?? '';
        $id = (int) ($_POST['id'] ?? 0);
        if (!in_array($cible, ['publication', 'reponse'], true) || $id <= 0) {
            $this->json(['erreur' => 'invalide'], 400);
        }

        if ($cible === 'publication') {
            $row = (new PublicationC())->getPublication($id);
            $idPub = $id;
        } else {
            $row = (new ReponseC())->getReponse($id);
            $idPub = $row ? (int) $row['id_publication'] : 0;
        }

        if (!$row || $row['statut'] !== 'approuve') {
            $this->json(['erreur' => 'introuvable'], 404);
        }

        $res = (new AimeC())->basculer($cible, $id, $user['id_user']);

        if ($res['moi'] && (int) $row['id_user'] !== $user['id_user']) {
            $texte = $cible === 'publication' ? ' a aimé votre publication.' : ' a aimé votre réponse.';
            $lien = '/conseils/detail?id=' . $idPub . ($cible === 'reponse' ? '#rep-' . $id : '');
            (new NotificationC())->ajouter((int) $row['id_user'], $this->nomAffiche($user) . $texte, $lien);
        }

        $this->json($res);
    }

    /** GET|POST /conseils/notifications */
    public function notifications(): void
    {
        $user = $this->exigerMembre();
        $nc = new NotificationC();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            self::csrf();
            $nc->toutMarquerLu($user['id_user']);
            $this->aller('/conseils/notifications');
        }

        $liste = $nc->liste($user['id_user']);
        $this->front('notifications', compact('liste') + ['currentPage' => 'notifications'], 'Notifications');
    }

    /** GET /conseils/notification?id= : marque comme lue puis ouvre le lien */
    public function lire(): void
    {
        $user = $this->exigerMembre();
        $id = (int) ($_GET['id'] ?? 0);
        $lien = (new NotificationC())->marquerLue($id, $user['id_user']);

        if ($lien !== null && (strpos($lien, '/conseils') === 0 || strpos($lien, '/espace/conseils') === 0)) {
            header('Location: ' . url($lien));
            exit;
        }
        $this->aller('/conseils/notifications');
    }

    /** POST /conseils/chatbot (JSON) : assistant basé sur les publications */
    public function chatbot(): void
    {
        if (!self::checkCsrf(is_string($_POST['csrf'] ?? null) ? $_POST['csrf'] : null)) {
            $this->json(['reply' => 'Session expirée, rechargez la page.', 'items' => []]);
        }

        $repondre = function (string $reply, array $items = []): void {
            $this->json(['reply' => $reply, 'items' => $items]);
        };
        $normaliser = static function (string $t): string {
            $t = mb_strtolower($t, 'UTF-8');
            return str_replace(
                ['à', 'â', 'ä', 'é', 'è', 'ê', 'ë', 'î', 'ï', 'ô', 'ö', 'ù', 'û', 'ü', 'ç', 'œ'],
                ['a', 'a', 'a', 'e', 'e', 'e', 'e', 'i', 'i', 'o', 'o', 'u', 'u', 'u', 'c', 'oe'],
                $t
            );
        };
        $contient = static function (string $texte, array $mots): bool {
            foreach ($mots as $m) {
                if (strpos($texte, $m) !== false) {
                    return true;
                }
            }
            return false;
        };
        $formater = static function (array $rows): array {
            $items = [];
            foreach ($rows as $r) {
                $items[] = [
                    'titre' => $r['titre'], 'type' => $r['type'], 'niveau' => $r['niveau'],
                    'region' => $r['region'], 'date' => date('d/m/Y', strtotime($r['date_publication'])),
                    'contenu' => $r['contenu'],
                ];
            }
            return $items;
        };

        $message = trim((string) ($_POST['message'] ?? ''));
        if ($message === '') {
            $repondre('Écrivez un message.');
        }

        $msg = $normaliser($message);
        $db = self::connection();

        try {
            if ($contient($msg, ['combien', 'nombre', 'statistique', 'total'])) {
                $s = $db->query("SELECT COUNT(*) AS total,
                        COALESCE(SUM(type = 'conseil'), 0) AS conseils,
                        COALESCE(SUM(type = 'alerte'), 0) AS alertes,
                        COALESCE(SUM(niveau = 'urgent'), 0) AS urgentes
                        FROM publication WHERE etat = 'publie' AND statut = 'approuve'")->fetch();
                $repondre('Il y a ' . $s['total'] . ' publications publiées : ' . $s['conseils']
                    . ' conseils, ' . $s['alertes'] . ' alertes (dont ' . $s['urgentes'] . ' urgentes).');
            }

            $where = '';
            $params = [];
            if ($contient($msg, ['urgent', 'urgence', 'danger', 'grave'])) {
                $where .= " AND niveau = 'urgent'";
            }
            if ($contient($msg, ['alerte', 'alert'])) {
                $where .= " AND type = 'alerte'";
            } elseif ($contient($msg, ['conseil', 'astuce', 'bonne pratique'])) {
                $where .= " AND type = 'conseil'";
            }

            $regions = $db->query("SELECT DISTINCT region FROM publication WHERE etat = 'publie' AND statut = 'approuve'")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($regions as $r) {
                if (strpos($msg, $normaliser($r)) !== false) {
                    $where .= ' AND region = :region';
                    $params['region'] = $r;
                    break;
                }
            }

            if ($where !== '') {
                $req = $db->prepare("SELECT * FROM publication WHERE etat = 'publie' AND statut = 'approuve' $where
                                     ORDER BY date_publication DESC, id_publication DESC LIMIT 5");
                $req->execute($params);
                $rows = $req->fetchAll();
                if (count($rows) === 0) {
                    $repondre('Aucune publication correspondante pour le moment.');
                }
                $repondre("Voici ce que j'ai trouvé (" . count($rows) . ') :', $formater($rows));
            }

            if ($contient($msg, ['aide', 'help', 'que peux', 'comment'])) {
                $repondre('Vous pouvez me demander : « alertes urgentes », « conseils », « conseils région Nord », « combien de publications ? » ou un mot-clé (ex : eau, sol, pluie).');
            }
            if ($contient($msg, ['bonjour', 'bonsoir', 'salut', 'salam', 'slm', 'hello', 'ahla', 'merci'])) {
                $repondre('Bonjour ! Demandez-moi par exemple : « alertes urgentes » ou « conseils irrigation ».');
            }

            $stop = ['comment', 'quels', 'quelles', 'quelle', 'quel', 'avez', 'vous', 'pour', 'dans', 'cette', 'faire', 'sont', 'avec', 'donne', 'donnez', 'moi', 'veux', 'voir'];
            $mots = [];
            foreach (preg_split('/[^a-z0-9]+/', $msg) as $w) {
                if (strlen($w) >= 4 && !in_array($w, $stop, true)) {
                    $mots[] = $w;
                }
            }
            $mots = array_slice(array_unique($mots), 0, 4);

            if (count($mots) > 0) {
                $cond = [];
                $p = [];
                foreach ($mots as $i => $w) {
                    $cond[] = "(titre LIKE :t$i OR contenu LIKE :c$i OR region LIKE :r$i)";
                    $p["t$i"] = $p["c$i"] = $p["r$i"] = '%' . $w . '%';
                }
                $req = $db->prepare("SELECT * FROM publication WHERE etat = 'publie' AND statut = 'approuve' AND (" . implode(' OR ', $cond) . ')
                                     ORDER BY date_publication DESC LIMIT 5');
                $req->execute($p);
                $rows = $req->fetchAll();
                if (count($rows) > 0) {
                    $repondre("Voici ce que j'ai trouvé (" . count($rows) . ') :', $formater($rows));
                }
            }

            $repondre("Je n'ai pas compris. Essayez : « alertes urgentes », « conseils » ou « aide ».");
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $repondre('Erreur serveur.');
        }
    }

    /* =====================================================
       BACK OFFICE (conseiller / administrateur)
    ===================================================== */

    /** GET /espace/conseils */
    public function index(): void
    {
        $user = $this->gestionnaire();

        $search = trim((string) ($_GET['search'] ?? ''));
        $tri = (string) ($_GET['tri'] ?? 'recent');
        $filtre = (string) ($_GET['filtre'] ?? 'tous');

        $pc = new PublicationC();
        $liste = $pc->listePublication($search, $tri, $filtre)->fetchAll();

        $parPage = 5;
        $total = count($liste);
        $nbPages = max(1, (int) ceil($total / $parPage));
        $page = max(1, min((int) ($_GET['page'] ?? 1), $nbPages));
        $affiche = array_slice($liste, ($page - 1) * $parPage, $parPage);

        $stats = $pc->statistiques();
        $pubsAttente = $pc->listeEnAttente();
        $repsAttente = (new ReponseC())->listeEnAttente();

        $this->back('index', compact('search', 'tri', 'filtre', 'total', 'nbPages', 'page', 'affiche', 'stats', 'pubsAttente', 'repsAttente'), 'Conseils & alertes', $user);
    }

    /** GET|POST /espace/conseils/ajouter */
    public function create(): void
    {
        $user = $this->gestionnaire();
        $erreur = '';
        $p = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            self::csrf();
            $erreur = validerPublicationPHP($_POST);
            if ($erreur === '') {
                (new PublicationC())->addPublication(new Publication(
                    $_POST['type'], trim($_POST['titre']), trim($_POST['contenu']), $_POST['niveau'],
                    trim($_POST['region']), $_POST['date_publication'], $_POST['etat'],
                                      
                ));
                self::flash('ok', 'Publication ajoutée.');
                $this->aller('/espace/conseils');
            }
            $p = $_POST;
        }

        $this->back('form', compact('p', 'erreur'), 'Ajouter un élément', $user);
    }

    /** GET|POST /espace/conseils/modifier */
    public function edit(): void
    {
        $user = $this->gestionnaire();
        $id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        $pc = new PublicationC();
        $p = $pc->getPublication($id);
        if (!$p) {
            self::flash('error', 'Publication introuvable.');
            $this->aller('/espace/conseils');
        }

        $erreur = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            self::csrf();
            $erreur = validerPublicationPHP($_POST);
            if ($erreur === '') {
                $pc->updatePublication(new Publication(
                    $_POST['type'], trim($_POST['titre']), trim($_POST['contenu']), $_POST['niveau'],
                    trim($_POST['region']), $_POST['date_publication'], $_POST['etat']
                ), $id);
                self::flash('ok', 'Publication mise à jour.');
                $this->aller('/espace/conseils');
            }
            $p = array_merge($p, $_POST);
        }

        $this->back('form', compact('p', 'erreur'), 'Modifier un élément', $user);
    }

    /** POST /espace/conseils/supprimer */
    public function delete(): void
    {
        $this->gestionnaire();
        self::csrf();
        (new PublicationC())->deletePublication((int) ($_POST['id'] ?? 0));
        self::flash('ok', 'Publication supprimée.');
        $this->aller('/espace/conseils');
    }

    /** GET /espace/conseils/reponses?id= */
    public function reponses(): void
    {
        $user = $this->gestionnaire();
        $idp = (int) ($_GET['id'] ?? 0);
        $p = (new PublicationC())->getPublication($idp);
        if (!$p) {
            self::flash('error', 'Publication introuvable.');
            $this->aller('/espace/conseils');
        }
        $reponses = (new ReponseC())->listeReponse($idp);
        $erreur = (string) ($_GET['erreur'] ?? '');

        $this->back('reponses', compact('p', 'reponses', 'erreur'), 'Réponses', $user);
    }

    /** POST /espace/conseils/reponses/ajouter */
    public function addReponse(): void
    {
        $user = $this->gestionnaire();
        self::csrf();

        $idp = (int) ($_POST['id_publication'] ?? 0);
        $contenu = trim((string) ($_POST['contenu'] ?? ''));

        if ($idp <= 0 || mb_strlen($contenu) < 3 || mb_strlen($contenu) > 1000) {
            $this->aller('/espace/conseils/reponses', ['id' => $idp, 'erreur' => 'La réponse doit contenir entre 3 et 1000 caractères.']);
        }

        $idNouveau = (new ReponseC())->addReponse(new Reponse($contenu, $idp, $user['id_user'], null, 'Conseiller'));
        // l'auteur de la publication est prévenu qu'un conseiller a répondu
        (new NotificationC())->nouvelleReponse((new ReponseC())->getReponse($idNouveau));
        $this->aller('/espace/conseils/reponses', ['id' => $idp]);
    }

    /** POST /espace/conseils/reponses/supprimer */
    public function deleteReponse(): void
    {
        $this->gestionnaire();
        self::csrf();
        (new ReponseC())->deleteReponse((int) ($_POST['id'] ?? 0));
        $this->aller('/espace/conseils/reponses', ['id' => (int) ($_POST['idp'] ?? 0)]);
    }

    /** GET /espace/conseils/moderation */
    public function moderation(): void
    {
        $user = $this->gestionnaire();
        $pubs = (new PublicationC())->listeEnAttente();
        $reps = (new ReponseC())->listeEnAttente();

        $notifs = array_slice((new NotificationC())->liste($user['id_user']), 0, 8);
        $this->back('moderation', compact('pubs', 'reps', 'notifs'), 'Modération', $user, 'moderation');
    }

    /** POST /espace/conseils/moderer */
    public function moderer(): void
    {
        $this->gestionnaire();
        self::csrf();

        $type = $_POST['type'] ?? '';
        $id = (int) ($_POST['id'] ?? 0);
        $accepte = ($_POST['action'] ?? '') === 'accepter';
        $statut = $accepte ? 'approuve' : 'refuse';
        $nc = new NotificationC();

        if ($id > 0 && $type === 'publication') {
            $pc = new PublicationC();
            $p = $pc->getPublication($id);
            if ($p && $p['statut'] === 'en_attente') {
                $pc->changerStatut($id, $statut);
                $titre = mb_strimwidth($p['titre'], 0, 40, '…');
                $nc->ajouter(
                    (int) $p['id_user'],
                    $accepte
                        ? 'Votre publication « ' . $titre . ' » a été acceptée.'
                        : 'Votre publication « ' . $titre . " » a été refusée par l'administrateur.",
                    $accepte ? '/conseils/detail?id=' . $id : '/conseils'
                );
            }
        } elseif ($id > 0 && $type === 'reponse') {
            $rc = new ReponseC();
            $r = $rc->getReponse($id);
            if ($r && $r['statut'] === 'en_attente') {
                $rc->changerStatut($id, $statut);
                $lien = '/conseils/detail?id=' . (int) $r['id_publication'] . '#rep-' . $id;
                $nc->ajouter(
                    (int) $r['id_user'],
                    $accepte ? 'Votre réponse a été acceptée.' : "Votre réponse a été refusée par l'administrateur.",
                    $accepte ? $lien : '/conseils'
                );
                if ($accepte) {
                    $nc->nouvelleReponse($r);
                }
            }
        }

        $this->aller(($_POST['retour'] ?? '') === 'index' ? '/espace/conseils' : '/espace/conseils/moderation');
    }
}