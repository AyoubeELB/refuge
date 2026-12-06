<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/HttpException.php';

class CommuneModel
{
    public function findAll(string $q = ''): array
    {
        $sql = 'SELECT id_commune, code_insee, nom, code_postal FROM COMMUNE';
        $params = [];
        if ($q !== '') {
            $like = addcslashes($q, '%_\\') . '%';
            $sql .= ' WHERE nom LIKE :q1 OR code_postal LIKE :q2';
            $params = [':q1' => $like, ':q2' => $like];
        }
        $stmt = getDatabaseConnection()->prepare($sql . ' ORDER BY nom LIMIT 100');
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Verifie que tous les identifiants de communes existent, sinon leve une 422.
     */
    public function assertExistent(array $ids): void
    {
        if (empty($ids)) {
            return;
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = getDatabaseConnection()->prepare(
            'SELECT COUNT(*) FROM COMMUNE WHERE id_commune IN (' . $placeholders . ')'
        );
        $stmt->execute(array_values($ids));
        if ((int) $stmt->fetchColumn() !== count($ids)) {
            throw new HttpException('Donnees invalides.', 422, ['communes' => 'au moins une commune est inconnue']);
        }
    }
}
