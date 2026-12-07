<?php

class ModuleTestStatement
{
    private $statement;
    public $parameters = array();

    public function __construct($statement)
    {
        $this->statement = $statement;
    }

    public function execute($parameters = array())
    {
        $this->parameters = $parameters;
        return $this->statement->execute($parameters);
    }

    public function fetchAll($mode)
    {
        return $this->statement->fetchAll($mode);
    }
}

class ModuleTestConnection
{
    private $pdo;
    public $prepared = array();

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function prepare($sql)
    {
        $wrapped = new ModuleTestStatement($this->pdo->prepare($sql));
        $this->prepared[] = array('sql' => $sql, 'statement' => $wrapped);
        return $wrapped;
    }
}

class config
{
    public static $connection;

    public static function getConnexion()
    {
        return self::$connection;
    }
}

require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Models' . DIRECTORY_SEPARATOR . 'Module.php';

function expect_value($expected, $actual, $message)
{
    if ($expected !== $actual) {
        throw new RuntimeException($message);
    }
}

function expect_exception($class, $callback, $message)
{
    try {
        $callback();
    } catch (Exception $exception) {
        if ($exception instanceof $class) {
            return;
        }
        throw $exception;
    }
    throw new RuntimeException($message);
}

$pdo = new PDO('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
foreach (array(
    'CREATE TABLE parcelle (id_parcelle INTEGER PRIMARY KEY, nom TEXT, surface_ha REAL, localisation TEXT, type_sol TEXT, id_user INTEGER)',
    'CREATE TABLE culture (id_culture INTEGER PRIMARY KEY, nom_culture TEXT, id_parcelle INTEGER)',
    'CREATE TABLE source_eau (id_source INTEGER PRIMARY KEY, nom TEXT)',
    'CREATE TABLE irrigation (id_irrigation INTEGER PRIMARY KEY, date TEXT, volume_m3 REAL, methode TEXT, nom_parcelle TEXT, id_parcelle INTEGER, id_source INTEGER)',
    'CREATE TABLE produit (id_produit INTEGER PRIMARY KEY, nom TEXT, categorie TEXT, prix REAL, stock INTEGER, unite TEXT, id_user INTEGER, valide INTEGER, date_publication_ms INTEGER)',
    'CREATE TABLE equipement (id_equipement INTEGER PRIMARY KEY, nom TEXT, type TEXT, date_achat TEXT, etat TEXT, id_user INTEGER)',
    'CREATE TABLE maintenance (id_maintenance INTEGER PRIMARY KEY, date_maintenance TEXT, type_maintenance TEXT, description TEXT, cout REAL, id_equipement INTEGER)',
    'CREATE TABLE dechet_agricole (id_dechet INTEGER PRIMARY KEY, type_dechet TEXT, quantite REAL, unite TEXT, date_enregistrement TEXT, statut TEXT, id_user INTEGER)',
    'CREATE TABLE suivi_dechet (id_suivi INTEGER PRIMARY KEY, id_dechet INTEGER, lieu_stockage TEXT, statut TEXT)',
    'CREATE TABLE conseil (id_conseil INTEGER PRIMARY KEY, type_publication TEXT, titre TEXT, contenu TEXT, niveau TEXT, date_publication TEXT, id_user INTEGER)',
    'CREATE TABLE alerte (id_alerte INTEGER PRIMARY KEY, type_publication TEXT, titre TEXT, message TEXT, niveau TEXT, date_alerte TEXT, localisation TEXT, id_user INTEGER)',
    'CREATE TABLE utilisateur (id_user INTEGER PRIMARY KEY, nom TEXT, email TEXT, mot_de_passe TEXT, telephone TEXT, role TEXT, date_creation TEXT)'
) as $sql) {
    $pdo->exec($sql);
}

$pdo->exec("INSERT INTO parcelle VALUES (1, 'Farmer plot', 2, 'Bizerte', 'Argileux', 42), (2, 'Other plot', 3, 'Nabeul', 'Sableux', 43), (3, 'Unassigned plot', 4, 'Beja', 'Limoneux', NULL)");
$pdo->exec("INSERT INTO culture VALUES (1, 'Tomates', 1), (2, 'Fraises', 2)");
$pdo->exec("INSERT INTO source_eau VALUES (1, 'Puits')");
$pdo->exec("INSERT INTO irrigation VALUES (1, '2026-01-01', 10, 'goutte', 'Farmer plot', 1, 1), (2, '2026-01-02', 20, 'aspersion', 'Other plot', 2, 1), (3, '2026-01-03', 30, 'manuel', 'Sans parcelle', NULL, 1)");
$pdo->exec("INSERT INTO produit VALUES (1, 'Produit valide', 'Légumes', 2.5, 10, 'kg', 43, 1, 100), (2, 'Brouillon du propriétaire', 'Légumes', 3, 5, 'kg', 42, 0, 1000), (3, 'Brouillon autre', 'Légumes', 4, 5, 'kg', 43, 0, 2000)");
$pdo->exec("INSERT INTO equipement VALUES (1, 'Tracteur', 'Véhicule', '2020-01-01', 'en service', 42), (2, 'Drone', 'Technologie', '2021-01-01', 'en service', 43)");
$pdo->exec("INSERT INTO maintenance VALUES (1, '2026-01-02', 'Révision', 'Entretien du tracteur', 20, 1), (2, '2026-01-03', 'Révision', 'Entretien du drone', 30, 2)");
$pdo->exec("INSERT INTO dechet_agricole VALUES (1, 'Déchets verts', 10, 'kg', '2026-01-01', 'Tri', 42), (2, 'Plastique', 20, 'kg', '2026-01-02', 'Tri', 43)");
$pdo->exec("INSERT INTO suivi_dechet VALUES (1, 1, 'Hangar A', 'Planifié'), (2, 2, 'Hangar B', 'Planifié')");
$pdo->exec("INSERT INTO conseil VALUES (1, 'Conseil Saison', 'Conseil public', 'Contenu conseil', 'info', '2026-01-01', NULL)");
$pdo->exec("INSERT INTO alerte VALUES (1, 'Alerte Météo', 'Alerte publique', 'Contenu alerte', 'avertissement', '2026-01-02', 'Bizerte', NULL)");
$pdo->exec("INSERT INTO utilisateur VALUES (1, 'Admin', 'admin@example.test', 'secret', '000', 'administrateur', '2026-01-01'), (42, 'Farmer', 'farmer@example.test', 'secret', '111', 'agriculteur', '2026-01-02')");

$parcelInsert = $pdo->prepare('INSERT INTO parcelle (nom, surface_ha, localisation, type_sol, id_user) VALUES (?, ?, ?, ?, ?)');
for ($index = 0; $index < 205; $index++) {
    $parcelInsert->execute(array('Farmer plot ' . ($index + 2), 1, 'Bizerte', 'Argileux', 42));
}

$productInsert = $pdo->prepare('INSERT INTO produit (nom, categorie, prix, stock, unite, id_user, valide, date_publication_ms) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
for ($index = 0; $index < 205; $index++) {
    $productInsert->execute(array('Public product ' . $index, 'Légumes', 1, 1, 'kg', 43, 1, $index + 1));
}

config::$connection = new ModuleTestConnection($pdo);
$farmer = array('id_user' => 42, 'role' => 'agriculteur');
$advisor = array('id_user' => 7, 'role' => 'conseiller');
$admin = array('id_user' => 1, 'role' => 'administrateur');
$buyer = array('id_user' => 9, 'role' => 'acheteur');

expect_value(
    array('parcelles', 'irrigation', 'marketplace', 'equipements', 'dechets', 'conseils'),
    array_keys(Module::available($farmer)),
    'The farmer module list should follow the defined role matrix.'
);
expect_value(
    array('parcelles', 'irrigation', 'conseils'),
    array_keys(Module::available($advisor)),
    'The advisor should only receive assigned modules.'
);
expect_value(
    array('parcelles', 'irrigation', 'marketplace', 'conseils', 'utilisateurs'),
    array_keys(Module::available($admin)),
    'The administrator should only receive assigned modules.'
);
expect_value(array(), array_keys(Module::available($buyer)), 'Buyer should not receive any undefined module access.');

$preparedCount = count(config::$connection->prepared);
expect_exception(InvalidArgumentException::class, function () use ($farmer) {
    Module::rows('unknown', $farmer);
}, 'Unknown module keys must be rejected.');
expect_exception(LogicException::class, function () use ($farmer) {
    Module::rows('utilisateurs', $farmer);
}, 'Unauthorized module access must be rejected.');
expect_exception(InvalidArgumentException::class, function () {
    Module::rows('dechets', array('role' => 'agriculteur'));
}, 'Owner-filtered queries must require a valid owner id.');
expect_value($preparedCount, count(config::$connection->prepared), 'Invalid keys and roles must be rejected before preparing SQL.');

$parcels = Module::rows('parcelles', $farmer);
expect_value(200, count($parcels), 'Parcelle rows must be capped at exactly 200.');
foreach ($parcels as $parcel) {
    expect_value(true, strpos($parcel['parcelle'], 'Farmer plot') === 0, 'Farmer parcel queries must not return another owner’s rows.');
}

$irrigation = Module::rows('irrigation', $farmer);
expect_value(1, count($irrigation), 'Irrigation rows must be filtered through the owning parcel.');
expect_value('Farmer plot', $irrigation[0]['parcelle'], 'Irrigation rows should use the real parcelle relation.');

$advisorParcels = Module::rows('parcelles', $advisor);
expect_value(200, count($advisorParcels), 'Unfiltered parcel queries must use the same fixed row limit.');

$allIrrigation = Module::rows('irrigation', $admin);
expect_value(3, count($allIrrigation), 'Advisor and administrator irrigation queries should include all rows.');

$products = Module::rows('marketplace', $farmer);
expect_value(200, count($products), 'Marketplace rows must be capped at exactly 200.');
$productNames = array_map(function ($row) { return $row['produit']; }, $products);
expect_value(true, in_array('Brouillon du propriétaire', $productNames, true), 'Farmers may see their own unvalidated product.');
expect_value(false, in_array('Brouillon autre', $productNames, true), 'Farmers must not see another owner’s unvalidated product.');

$allProducts = Module::rows('marketplace', $admin);
expect_value(200, count($allProducts), 'Unfiltered marketplace rows must be capped at exactly 200.');
$allProductNames = array_map(function ($row) { return $row['produit']; }, $allProducts);
expect_value(true, in_array('Brouillon autre', $allProductNames, true), 'Administrators should receive the unfiltered marketplace query.');

$equipment = Module::rows('equipements', $farmer);
expect_value(1, count($equipment), 'Equipment rows must be filtered by owner.');
expect_value('Entretien du tracteur', $equipment[0]['description_maintenance'], 'Maintenance must use the real equipment relation.');

$waste = Module::rows('dechets', $farmer);
expect_value(1, count($waste), 'Waste rows must be filtered by owner.');
expect_value('Hangar A', $waste[0]['lieu_stockage'], 'Waste tracking must use the real suivi_dechet relation.');

$publications = Module::rows('conseils', $farmer);
expect_value(2, count($publications), 'Advice rows should combine the real advice and alert tables.');

$users = Module::rows('utilisateurs', $admin);
expect_value(false, array_key_exists('email', $users[0]), 'User rows must not expose email.');
expect_value(false, array_key_exists('mot_de_passe', $users[0]), 'User rows must not expose passwords.');
expect_value(false, array_key_exists('telephone', $users[0]), 'User rows must not expose phone numbers.');

foreach (config::$connection->prepared as $prepared) {
    expect_value(true, strpos($prepared['sql'], 'LIMIT 200') !== false, 'Every query must have a fixed 200-row limit.');
}

$marketplaceQuery = null;
foreach (config::$connection->prepared as $prepared) {
    if (strpos($prepared['sql'], 'FROM produit p') !== false && strpos($prepared['sql'], 'p.id_user = ?') !== false) {
        $marketplaceQuery = $prepared;
    }
}
expect_value(true, $marketplaceQuery !== null, 'The farmer marketplace query should be prepared.');
expect_value(true, strpos($marketplaceQuery['sql'], 'WHERE (p.valide = 1 OR p.id_user = ?)') !== false, 'The product OR condition must remain grouped.');
expect_value(array(42), $marketplaceQuery['statement']->parameters, 'Owner ids must be bound, not interpolated into SQL.');
expect_value(false, strpos($marketplaceQuery['sql'], '42') !== false, 'Owner ids must not appear in SQL text.');

echo "Module model checks passed.\n";
