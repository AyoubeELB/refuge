<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/HttpException.php';
require_once __DIR__ . '/IncidentModel.php';
require_once __DIR__ . '/CommuneModel.php';

class ZoneModel
{
    // Valeurs reprises du dictionnaire de donnees (.docs, table ZONE_GEOGRAPHIQUE)
    public const TYPES = ['Foyer', 'Sécurité', 'Évacuation', 'Confinement'];

    /**
     * Zones rattachees a un incident non clos, avec la liste des communes couvertes.
     */
    public function findActive(array $filters = []): array
    {
        $conditions = ['i.statut <> :clos'];
        $params = [':clos' => 'CLOS'];

        if (!empty($filters['id_incident'])) {
            $conditions[] = 'z.id_incident = :id_incident';
            $params[':id_incident'] = $filters['id_incident'];
        }
        if (!empty($filters['id_commune'])) {
            $conditions[] = 'EXISTS (SELECT 1 FROM COUVRIR cf WHERE cf.id_zone = z.id_zone AND cf.id_commune = :id_commune)';
            $params[':id_commune'] = $filters['id_commune'];
        }

        $stmt = getDatabaseConnection()->prepare(
            'SELECT z.id_zone, z.nom_zone, z.type_zone, z.geometrie, z.id_incident,
                    i.reference AS incident_ref, i.gravite, i.statut AS statut_incident
             FROM ZONE_GEOGRAPHIQUE z
             INNER JOIN INCIDENT i ON i.id_incident = z.id_incident
             WHERE ' . implode(' AND ', $conditions) . '
             ORDER BY z.id_incident DESC, z.id_zone'
        );
        $stmt->execute($params);
        return $this->ajouterCommunes($stmt->fetchAll());
    }

    public function findById(int $id): ?array
    {
        $stmt = getDatabaseConnection()->prepare(
            'SELECT z.id_zone, z.nom_zone, z.type_zone, z.geometrie, z.id_incident,
                    i.reference AS incident_ref, i.gravite, i.statut AS statut_incident
             FROM ZONE_GEOGRAPHIQUE z
             INNER JOIN INCIDENT i ON i.id_incident = z.id_incident
             WHERE z.id_zone = :id'
        );
        $stmt->execute([':id' => $id]);
        $zone = $stmt->fetch();
        return $zone === false ? null : $this->ajouterCommunes([$zone])[0];
    }

    /**
     * Incident auquel appartient une zone, ou null si la zone n'existe pas.
     */
    public function incidentDeZone(int $idZone): ?int
    {
        $stmt = getDatabaseConnection()->prepare('SELECT id_incident FROM ZONE_GEOGRAPHIQUE WHERE id_zone = :id');
        $stmt->execute([':id' => $idZone]);
        $id = $stmt->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    public function create(array $data): int
    {
        $this->assertIncident($data['id_incident']);
        $communes = $data['communes'] ?? [];
        (new CommuneModel())->assertExistent($communes);

        $pdo = getDatabaseConnection();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO ZONE_GEOGRAPHIQUE (nom_zone, type_zone, geometrie, id_incident)
                 VALUES (:nom_zone, :type_zone, :geometrie, :id_incident)'
            );
            $stmt->execute([
                ':nom_zone' => $data['nom_zone'],
                ':type_zone' => $data['type_zone'],
                ':geometrie' => $data['geometrie'],
                ':id_incident' => $data['id_incident'],
            ]);
            $id = (int) $pdo->lastInsertId();
            $this->remplacerCommunes($id, $communes);
            $pdo->commit();
            return $id;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public function update(int $id, array $data): void
    {
        if ($this->incidentDeZone($id) === null) {
            throw new HttpException('Zone introuvable.', 404);
        }
        if (isset($data['id_incident'])) {
            $this->assertIncident($data['id_incident']);
        }
        if (isset($data['communes'])) {
            (new CommuneModel())->assertExistent($data['communes']);
        }

        $pdo = getDatabaseConnection();
        $pdo->beginTransaction();
        try {
            $sets = [];
            $params = [':id' => $id];
            foreach (['nom_zone', 'type_zone', 'geometrie', 'id_incident'] as $champ) {
                if (array_key_exists($champ, $data)) {
                    $sets[] = $champ . ' = :' . $champ;
                    $params[':' . $champ] = $data[$champ];
                }
            }
            if (!empty($sets)) {
                $pdo->prepare('UPDATE ZONE_GEOGRAPHIQUE SET ' . implode(', ', $sets) . ' WHERE id_zone = :id')
                    ->execute($params);
            }
            if (isset($data['communes'])) {
                $this->remplacerCommunes($id, $data['communes']);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    private function remplacerCommunes(int $idZone, array $communes): void
    {
        $pdo = getDatabaseConnection();
        $pdo->prepare('DELETE FROM COUVRIR WHERE id_zone = :id')->execute([':id' => $idZone]);
        $insert = $pdo->prepare('INSERT INTO COUVRIR (id_commune, id_zone) VALUES (:id_commune, :id_zone)');
        foreach ($communes as $idCommune) {
            $insert->execute([':id_commune' => $idCommune, ':id_zone' => $idZone]);
        }
    }

    private function ajouterCommunes(array $zones): array
    {
        if (empty($zones)) {
            return $zones;
        }
        $ids = array_map(static fn (array $z): int => (int) $z['id_zone'], $zones);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = getDatabaseConnection()->prepare(
            'SELECT cv.id_zone, co.id_commune, co.nom, co.code_postal
             FROM COUVRIR cv
             INNER JOIN COMMUNE co ON co.id_commune = cv.id_commune
             WHERE cv.id_zone IN (' . $placeholders . ')
             ORDER BY co.nom'
        );
        $stmt->execute($ids);

        $parZone = [];
        foreach ($stmt->fetchAll() as $ligne) {
            $idZone = (int) $ligne['id_zone'];
            unset($ligne['id_zone']);
            $parZone[$idZone][] = $ligne;
        }
        foreach ($zones as &$zone) {
            $zone['communes'] = $parZone[(int) $zone['id_zone']] ?? [];
        }
        unset($zone);
        return $zones;
    }

    private function assertIncident(int $idIncident): void
    {
        if (!(new IncidentModel())->exists($idIncident)) {
            throw new HttpException('Donnees invalides.', 422, ['id_incident' => 'incident inconnu']);
        }
    }
}
