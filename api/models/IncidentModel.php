<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/HttpException.php';

class IncidentModel
{
    public const GRAVITES = ['FAIBLE', 'MOYEN', 'ELEVE', 'CRITIQUE'];
    public const STATUTS = ['SIGNALE', 'EN_COURS', 'MAITRISE', 'CLOS'];

    private const COLONNES = 'id_incident, reference, type_incident, gravite, description, date_debut, statut';

    /**
     * Incidents non clos, les plus graves et les plus recents d'abord.
     */
    public function findActive(array $filters = []): array
    {
        $conditions = ['statut <> :clos'];
        $params = [':clos' => 'CLOS'];

        if (!empty($filters['statut'])) {
            $conditions[] = 'statut = :statut';
            $params[':statut'] = $filters['statut'];
        }
        if (!empty($filters['gravite'])) {
            $conditions[] = 'gravite = :gravite';
            $params[':gravite'] = $filters['gravite'];
        }

        $stmt = getDatabaseConnection()->prepare(
            'SELECT ' . self::COLONNES . '
             FROM INCIDENT
             WHERE ' . implode(' AND ', $conditions) . '
             ORDER BY FIELD(gravite, \'CRITIQUE\', \'ELEVE\', \'MOYEN\', \'FAIBLE\'), date_debut DESC'
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = getDatabaseConnection()->prepare(
            'SELECT ' . self::COLONNES . ' FROM INCIDENT WHERE id_incident = :id'
        );
        $stmt->execute([':id' => $id]);
        $incident = $stmt->fetch();
        return $incident === false ? null : $incident;
    }

    public function exists(int $id): bool
    {
        $stmt = getDatabaseConnection()->prepare('SELECT 1 FROM INCIDENT WHERE id_incident = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetchColumn() !== false;
    }

    public function create(array $data): int
    {
        $pdo = getDatabaseConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO INCIDENT (reference, type_incident, gravite, description, date_debut, statut)
             VALUES (:reference, :type_incident, :gravite, :description, :date_debut, :statut)'
        );

        $referenceImposee = isset($data['reference']);
        // Quelques essais si deux agents declarent un incident au meme instant (reference unique)
        for ($essai = 0; $essai < 3; $essai++) {
            $reference = $referenceImposee ? $data['reference'] : $this->prochaineReference();
            try {
                $stmt->execute([
                    ':reference' => $reference,
                    ':type_incident' => $data['type_incident'],
                    ':gravite' => $data['gravite'],
                    ':description' => $data['description'] ?? null,
                    ':date_debut' => $data['date_debut'] ?? date('Y-m-d H:i:s'),
                    ':statut' => $data['statut'] ?? 'SIGNALE',
                ]);
                return (int) $pdo->lastInsertId();
            } catch (PDOException $e) {
                if ($e->getCode() !== '23000') {
                    throw $e;
                }
                if ($referenceImposee) {
                    throw new HttpException('Donnees invalides.', 422, ['reference' => 'reference deja utilisee']);
                }
            }
        }
        throw new HttpException('Impossible de generer une reference, reessayez.', 409);
    }

    public function update(int $id, array $data): void
    {
        if (!$this->exists($id)) {
            throw new HttpException('Incident introuvable.', 404);
        }

        $autorises = ['type_incident', 'gravite', 'description', 'date_debut', 'statut'];
        $sets = [];
        $params = [':id' => $id];
        foreach ($autorises as $champ) {
            if (array_key_exists($champ, $data)) {
                $sets[] = $champ . ' = :' . $champ;
                $params[':' . $champ] = $data[$champ];
            }
        }

        $stmt = getDatabaseConnection()->prepare(
            'UPDATE INCIDENT SET ' . implode(', ', $sets) . ' WHERE id_incident = :id'
        );
        $stmt->execute($params);
    }

    /**
     * Reference metier au format INC-AAAA-NNN, sequence remise a zero chaque annee.
     */
    private function prochaineReference(): string
    {
        $prefixe = 'INC-' . date('Y') . '-';
        $stmt = getDatabaseConnection()->prepare(
            'SELECT MAX(CAST(SUBSTRING(reference, :debut) AS UNSIGNED))
             FROM INCIDENT
             WHERE reference LIKE :prefixe'
        );
        $stmt->execute([':debut' => strlen($prefixe) + 1, ':prefixe' => $prefixe . '%']);
        $max = (int) $stmt->fetchColumn();
        return $prefixe . str_pad((string) ($max + 1), 3, '0', STR_PAD_LEFT);
    }
}
