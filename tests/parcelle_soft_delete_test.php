<?php
/**
 * Scénarios de la suppression logique des parcelles (soft delete).
 * Tout se passe dans une transaction annulée à la fin : la base n'est pas modifiée.
 */
require dirname(__DIR__) . '/app/Core/bootstrap.php';

function check($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException('ÉCHEC : ' . $message);
    }
    echo "  ok - $message\n";
}

/** Appelle une action d'API comme si le JSON avait été envoyé par le navigateur. */
function api(ParcelleController $controller, $method, array $data)
{
    $property = new ReflectionProperty('Controller', 'input');
    $property->setAccessible(true);
    $property->setValue($controller, $data);
    return $controller->$method();
}

/** Contenu HTML de la page publique du Front Office. */
function frontHtml()
{
    ob_start();
    (new ParcelleController())->decouvrir();
    return ob_get_clean();
}

function idsOf(array $parcelles)
{
    return array_map(function ($p) { return (int)$p['id']; }, $parcelles);
}

$db = config::getConnexion();
$db->beginTransaction();

try {
    // Une parcelle active d'un agriculteur, pour le test
    $row = $db->query("SELECT p.id_parcelle, p.nom, p.id_user FROM parcelle p JOIN utilisateur u ON u.id_user = p.id_user
                       WHERE p.date_suppression IS NULL AND u.role = 'agriculteur' ORDER BY p.id_parcelle LIMIT 1")->fetch();
    check($row !== false, 'une parcelle active d\'un agriculteur existe');
    $id = (int)$row['id_parcelle'];
    $owner = (int)$row['id_user'];
    $other = (int)$db->query("SELECT id_user FROM utilisateur WHERE role = 'agriculteur' AND id_user <> $owner LIMIT 1")->fetchColumn();
    $admin = (int)$db->query("SELECT id_user FROM utilisateur WHERE role = 'administrateur' LIMIT 1")->fetchColumn();
    $culturesAvant = (int)$db->query("SELECT COUNT(*) FROM culture WHERE id_parcelle = $id")->fetchColumn();
    echo "Parcelle testée : #$id « {$row['nom']} » (propriétaire #$owner, $culturesAvant culture(s))\n";

    // 1. Un autre agriculteur ne peut pas la supprimer
    $_SESSION['user_id'] = $other;
    $refus = false;
    try { api(new ParcelleController(), 'destroy', array('id' => $id)); } catch (RuntimeException $e) { $refus = true; }
    check($refus, 'un agriculteur ne peut pas supprimer la parcelle d\'un autre');

    // 2. Le propriétaire la supprime : suppression LOGIQUE
    $_SESSION['user_id'] = $owner;
    api(new ParcelleController(), 'destroy', array('id' => $id));
    $date = $db->query("SELECT date_suppression FROM parcelle WHERE id_parcelle = $id")->fetchColumn();
    check($date !== false, 'la ligne de la parcelle est conservée en base');
    check($date !== null, 'date_suppression est renseignée (' . $date . ')');
    check((int)$db->query("SELECT COUNT(*) FROM culture WHERE id_parcelle = $id")->fetchColumn() === $culturesAvant, 'les cultures associées sont conservées');

    // 3. Elle disparaît des listes actives (agriculteur, API, Front Office)
    $controller = new ParcelleController();
    check(!in_array($id, idsOf($controller->listParcelles($owner)), true), 'absente de la liste de l\'agriculteur');
    check(!in_array($id, idsOf($controller->listParcellesAvecCultures($owner)), true), 'absente de l\'API parcelles.list');
    $fermee = false;
    try { api(new ParcelleController(), 'update', array('id' => $id, 'nom' => 'X')); } catch (RuntimeException $e) { $fermee = true; }
    check($fermee, 'une parcelle supprimée ne peut plus être modifiée');

    // 4. L'administrateur la voit avec le statut « Supprimée », son propriétaire et la date
    $toutes = $controller->listParcellesAvecCultures(null, 'toutes');
    $vue = null;
    foreach ($toutes as $p) { if ((int)$p['id'] === $id) $vue = $p; }
    check($vue !== null && $vue['supprimee'] === true, 'le Back Office administrateur la liste comme supprimée');
    check($vue['owner'] !== null && $vue['dateSuppression'] === $date, 'propriétaire et date de suppression disponibles');
    check($controller->statsParcelles()['supprimees'] >= 1, 'le compteur « Parcelles supprimées » est à jour');

    // 5. Front Office : absente pour le public, visible dans l'historique pour l'administrateur
    $nom = htmlspecialchars($row['nom'], ENT_QUOTES, 'UTF-8');
    unset($_SESSION['user_id']);
    $public = frontHtml();
    check(strpos($public, 'id="parcelles"') !== false && strpos($public, 'id="cultures"') !== false, 'les sections #parcelles et #cultures existent');
    check(strpos($public, 'id="detail-' . $id . '"') === false, 'le public ne voit plus la parcelle');
    check(strpos($public, 'Parcelles supprimées') === false, 'le public ne voit pas l\'historique');
    $_SESSION['user_id'] = $admin;
    $adminHtml = frontHtml();
    check(strpos($adminHtml, 'Parcelles supprimées') !== false && strpos($adminHtml, $nom) !== false, 'l\'administrateur la voit dans « Parcelles supprimées »');

    // 6. Restauration par l'administrateur
    api(new ParcelleController(), 'restore', array('id' => $id));
    check($db->query("SELECT date_suppression FROM parcelle WHERE id_parcelle = $id")->fetchColumn() === null, 'l\'administrateur peut restaurer la parcelle');
    check(in_array($id, idsOf($controller->listParcelles($owner)), true), 'restaurée, elle revient dans la liste de l\'agriculteur');
} finally {
    $db->rollBack();
    unset($_SESSION['user_id']);
}

echo "Parcelle soft delete scenarios passed.\n";
