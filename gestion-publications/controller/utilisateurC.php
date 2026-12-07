<?php
include_once __DIR__ . '/../config.php';

class UtilisateurC
{
    // retourne la ligne de l'utilisateur, ou false s'il n'existe pas
    public function parEmail(string $email)
    {
        $db = config::getConnexion();
        $req = $db->prepare('SELECT * FROM utilisateur WHERE email = :e');
        $req->execute(['e' => $email]);
        return $req->fetch();
    }

    // crée le compte (mot de passe haché) et retourne son id
    public function inscrire(string $nom, string $email, string $motDePasse): int
    {
        $db = config::getConnexion();
        $req = $db->prepare('INSERT INTO utilisateur (nom, email, mot_de_passe) VALUES (:n, :e, :m)');
        $req->execute([
            'n' => $nom,
            'e' => $email,
            'm' => password_hash($motDePasse, PASSWORD_DEFAULT),
        ]);
        return (int) $db->lastInsertId();
    }
}