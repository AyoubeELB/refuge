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

    public function findAll(): array
    {
        $stmt = getDatabaseConnection()->prepare(
            'SELECT id_utilisateur, email, role, date_creation
             FROM UTILISATEUR
             ORDER BY date_creation DESC, id_utilisateur DESC'
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = getDatabaseConnection()->prepare(
            'SELECT id_utilisateur, email, role, date_creation
             FROM UTILISATEUR
             WHERE id_utilisateur = :id'
        );
        $stmt->execute([':id' => $id]);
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

    public function updateRole(int $id, string $role): bool
    {
        $stmt = getDatabaseConnection()->prepare(
            'UPDATE UTILISATEUR SET role = :role WHERE id_utilisateur = :id'
        );
        $stmt->execute([':role' => $role, ':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    public function aDesHistoriques(int $id): bool
    {
        $stmt = getDatabaseConnection()->prepare(
            'SELECT 1 FROM HISTORIQUE_MAJ WHERE id_utilisateur = :id LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetchColumn() !== false;
    }

    public function delete(int $id): bool
    {
        $stmt = getDatabaseConnection()->prepare('DELETE FROM UTILISATEUR WHERE id_utilisateur = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    public function findCommunesSuivies(int $idUtilisateur): array
    {
        $stmt = getDatabaseConnection()->prepare(
            'SELECT c.id_commune, c.code_insee, c.nom, c.code_postal
             FROM SURVEILLER_COMMUNE sc
             INNER JOIN COMMUNE c ON c.id_commune = sc.id_commune
             WHERE sc.id_utilisateur = :id
             ORDER BY c.nom ASC'
        );
        $stmt->execute([':id' => $idUtilisateur]);
        return $stmt->fetchAll();
    }

    public function ajouterCommuneSuivie(int $idUtilisateur, int $idCommune): void
    {
        $stmt = getDatabaseConnection()->prepare(
            'INSERT IGNORE INTO SURVEILLER_COMMUNE (id_commune, id_utilisateur)
             VALUES (:id_commune, :id_utilisateur)'
        );
        $stmt->execute([
            ':id_commune' => $idCommune,
            ':id_utilisateur' => $idUtilisateur,
        ]);
    }

    public function retirerCommuneSuivie(int $idUtilisateur, int $idCommune): void
    {
        $stmt = getDatabaseConnection()->prepare(
            'DELETE FROM SURVEILLER_COMMUNE
             WHERE id_commune = :id_commune AND id_utilisateur = :id_utilisateur'
        );
        $stmt->execute([
            ':id_commune' => $idCommune,
            ':id_utilisateur' => $idUtilisateur,
        ]);
    }
}
