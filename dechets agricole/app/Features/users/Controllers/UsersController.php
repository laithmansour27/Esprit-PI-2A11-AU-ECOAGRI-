<?php

class UsersController extends Controller
{
    public function findByEmail($email)
    {
        $stmt = config::getConnexion()->prepare(
            'SELECT id_user, nom, email, telephone, role, mot_de_passe, date_creation
             FROM utilisateur WHERE LOWER(TRIM(email)) = ? LIMIT 1'
        );
        $stmt->execute(array(strtolower(trim((string)$email))));
        $row = $stmt->fetch();
        return $row ? $this->hydrate($row) : null;
    }

    public function emailTaken($email, $exceptId = null)
    {
        $db = config::getConnexion();
        if ($exceptId === null) {
            $stmt = $db->prepare('SELECT 1 FROM utilisateur WHERE LOWER(TRIM(email)) = ? LIMIT 1');
            $stmt->execute(array(strtolower(trim((string)$email))));
        } else {
            $stmt = $db->prepare('SELECT 1 FROM utilisateur WHERE LOWER(TRIM(email)) = ? AND id_user <> ? LIMIT 1');
            $stmt->execute(array(strtolower(trim((string)$email)), (int)$exceptId));
        }
        return (bool)$stmt->fetchColumn();
    }

    public function all()
    {
        $rows = config::getConnexion()
            ->query('SELECT id_user, nom, email, telephone, role, date_creation FROM utilisateur ORDER BY date_creation DESC, id_user DESC')
            ->fetchAll();
        return array_map(array($this, 'hydrate'), $rows);
    }

    public function roleStats()
    {
        $counts = array(
            'administrateur' => 0,
            'agriculteur' => 0,
            'conseiller' => 0,
            'acheteur' => 0
        );
        $rows = config::getConnexion()
            ->query('SELECT role, COUNT(*) AS total FROM utilisateur GROUP BY role')
            ->fetchAll();
        $total = 0;
        foreach ($rows as $row) {
            $count = (int)$row['total'];
            $total += $count;
            if (array_key_exists($row['role'], $counts)) {
                $counts[$row['role']] = $count;
            }
        }

        $roles = array(
            array('key' => 'administrateur', 'label' => 'Administrateurs', 'color' => '#7651a8'),
            array('key' => 'agriculteur', 'label' => 'Agriculteurs', 'color' => '#2f7048'),
            array('key' => 'conseiller', 'label' => 'Conseillers', 'color' => '#d99b24'),
            array('key' => 'acheteur', 'label' => 'Acheteurs', 'color' => '#2783a5')
        );
        foreach ($roles as &$role) {
            $role['count'] = $counts[$role['key']];
            $role['percentage'] = $total > 0 ? round($role['count'] * 100 / $total, 1) : 0;
        }
        unset($role);

        return array('total' => $total, 'roles' => $roles);
    }

    public function findById($id)
    {
        $stmt = config::getConnexion()->prepare(
            'SELECT id_user, nom, email, telephone, role, mot_de_passe, date_creation
             FROM utilisateur WHERE id_user = ?'
        );
        $stmt->execute(array((int)$id));
        $row = $stmt->fetch();
        return $row ? $this->hydrate($row) : null;
    }

    public function create(UserModel $user)
    {
        $db = config::getConnexion();
        $stmt = $db->prepare('INSERT INTO utilisateur (nom, email, mot_de_passe, telephone, role) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute(array(
            $user->getNom(),
            $user->getEmail(),
            $user->getMotDePasse(),
            $user->getTelephone() !== '' ? $user->getTelephone() : null,
            $user->getRole()
        ));
        return (string)$db->lastInsertId();
    }

    public function update($id, UserModel $user)
    {
        $db = config::getConnexion();
        if ($user->getMotDePasse() !== null && $user->getMotDePasse() !== '') {
            $stmt = $db->prepare('UPDATE utilisateur SET nom = ?, email = ?, telephone = ?, role = ?, mot_de_passe = ? WHERE id_user = ?');
            $stmt->execute(array($user->getNom(), $user->getEmail(), $user->getTelephone() ?: null, $user->getRole(), $user->getMotDePasse(), (int)$id));
            return;
        }
        $stmt = $db->prepare('UPDATE utilisateur SET nom = ?, email = ?, telephone = ?, role = ? WHERE id_user = ?');
        $stmt->execute(array($user->getNom(), $user->getEmail(), $user->getTelephone() ?: null, $user->getRole(), (int)$id));
    }

    public function updateProfile($id, UserModel $user)
    {
        $db = config::getConnexion();
        if ($user->getMotDePasse() !== null && $user->getMotDePasse() !== '') {
            $stmt = $db->prepare('UPDATE utilisateur SET nom = ?, email = ?, telephone = ?, mot_de_passe = ? WHERE id_user = ?');
            $stmt->execute(array($user->getNom(), $user->getEmail(), $user->getTelephone() ?: null, $user->getMotDePasse(), (int)$id));
            return;
        }
        $stmt = $db->prepare('UPDATE utilisateur SET nom = ?, email = ?, telephone = ? WHERE id_user = ?');
        $stmt->execute(array($user->getNom(), $user->getEmail(), $user->getTelephone() ?: null, (int)$id));
    }

    public function delete($id)
    {
        $stmt = config::getConnexion()->prepare('DELETE FROM utilisateur WHERE id_user = ?');
        $stmt->execute(array((int)$id));
    }

    public function passwordMatches($stored, $password)
    {
        $stored = (string)$stored;
        return password_verify($password, $stored) || hash_equals($stored, $password);
    }

    public function splitName($fullName)
    {
        $parts = preg_split('/\s+/', trim((string)$fullName), 2);
        return array(isset($parts[0]) ? $parts[0] : '', isset($parts[1]) ? $parts[1] : '');
    }

    public function roleFromLabel($label)
    {
        $map = array(
            'Agriculteur' => 'agriculteur',
            'Conseiller' => 'conseiller',
            'Acheteur' => 'acheteur',
            'Administrateur' => 'administrateur',
            'agriculteur' => 'agriculteur',
            'conseiller' => 'conseiller',
            'acheteur' => 'acheteur',
            'administrateur' => 'administrateur'
        );
        return isset($map[$label]) ? $map[$label] : null;
    }

    public function roleLabel($role)
    {
        $map = array(
            'agriculteur' => 'Agriculteur',
            'conseiller' => 'Conseiller',
            'acheteur' => 'Acheteur',
            'administrateur' => 'Administrateur'
        );
        return isset($map[$role]) ? $map[$role] : ucfirst((string)$role);
    }

    public function payload(UserModel $user)
    {
        $names = $this->splitName($user->getNom());
        return array(
            'id' => (string)$user->getId(),
            'prenom' => $names[0],
            'nom' => $names[1],
            'email' => $user->getEmail(),
            'telephone' => $user->getTelephone(),
            'role' => $this->roleLabel($user->getRole()),
            'date' => substr((string)$user->getDateCreation(), 0, 10)
        );
    }

    private function hydrate(array $row)
    {
        return new UserModel(
            $row['nom'],
            $row['email'],
            $row['role'],
            (int)$row['id_user'],
            $row['telephone'],
            $row['date_creation'],
            isset($row['mot_de_passe']) ? $row['mot_de_passe'] : null
        );
    }

    public function index()
    {
        $user = require_role(array('administrateur'));
        $initialUsers = array();
        $error = null;

        try {
            foreach ($this->all() as $row) {
                $initialUsers[] = $this->payload($row);
            }
        } catch (RuntimeException $exception) {
            $error = $exception->getMessage();
        }

        $this->render('users/users.php', array(
            'user' => $user,
            'error' => $error,
            'roleLabel' => ucfirst($user['role']),
            'initial' => mb_strtoupper(mb_substr($user['nom'], 0, 1, 'UTF-8'), 'UTF-8'),
            'usersJson' => json_encode($initialUsers, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT),
        ));
    }
}
