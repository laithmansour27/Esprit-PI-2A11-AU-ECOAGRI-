<?php
declare(strict_types=1);

class UserProfile
{
    public function __construct(private PDO $pdo)
    {
    }

    public function findById(int $userId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id_user, nom, email, telephone, gouvernorat
             FROM utilisateurs
             WHERE id_user = ?'
        );
        $statement->execute([$userId]);
        $profile = $statement->fetch();

        return is_array($profile) ? $profile : null;
    }

    public function update(
        int $userId,
        string $name,
        string $email,
        ?string $telephone,
        ?string $governorate
    ): void {
        $statement = $this->pdo->prepare(
            'UPDATE utilisateurs
             SET nom = ?, email = ?, telephone = ?, gouvernorat = ?
             WHERE id_user = ?'
        );
        $statement->execute([
            $name,
            $email,
            $telephone,
            $governorate,
            $userId,
        ]);
    }
}
