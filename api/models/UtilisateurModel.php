<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class UtilisateurModel
{
    /**
     * Compte complet (avec l'empreinte du mot de passe) pour la verification de connexion uniquement.
     */
    public function findByEmailForLogin(string $email): ?array
    {
        $stmt = getDatabaseConnection()->prepare(
            'SELECT id_utilisateur, email, mot_de_passe_hash, role
             FROM UTILISATEUR
             WHERE email = :email'
        );
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();
        return $user === false ? null : $user;
    }

    public function emailExiste(string $email): bool
    {
        $stmt = getDatabaseConnection()->prepare('SELECT 1 FROM UTILISATEUR WHERE email = :email');
        $stmt->execute([':email' => $email]);
        return $stmt->fetchColumn() !== false;
    }

    public function create(string $email, string $hash, string $role = 'CITOYEN'): int
    {
        $pdo = getDatabaseConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO UTILISATEUR (email, mot_de_passe_hash, role, date_creation)
             VALUES (:email, :hash, :role, NOW())'
        );
        $stmt->execute([':email' => $email, ':hash' => $hash, ':role' => $role]);
        return (int) $pdo->lastInsertId();
    }

    public function updateHash(int $id, string $hash): void
    {
        $stmt = getDatabaseConnection()->prepare(
            'UPDATE UTILISATEUR SET mot_de_passe_hash = :hash WHERE id_utilisateur = :id'
        );
        $stmt->execute([':hash' => $hash, ':id' => $id]);
    }
}
