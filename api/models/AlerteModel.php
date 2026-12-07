<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/HttpException.php';
require_once __DIR__ . '/IncidentModel.php';
require_once __DIR__ . '/ZoneModel.php';

class AlerteModel
{
    public const TYPES = ['INFORMATION', 'RECOMMANDATION', 'ALERTE', 'CONSIGNE_OFFICIELLE'];

    private const SELECT = 'SELECT a.id_alerte, a.titre, a.message, a.type_alerte, a.date_emission,
                        a.id_zone, z.nom_zone, a.id_incident, i.reference AS incident_ref
                 FROM ALERTE a
                 LEFT JOIN ZONE_GEOGRAPHIQUE z ON z.id_zone = a.id_zone
                 LEFT JOIN INCIDENT i ON i.id_incident = a.id_incident';

    /**
     * Alertes les plus recentes, filtrables par commune (via les zones qui la couvrent),
     * par zone, par incident ou par type.
     */
    public function findAll(array $filters = [], int $limit = 50): array
    {
        $conditions = [];
        $params = [];

        if (!empty($filters['id_commune'])) {
            $conditions[] = 'EXISTS (SELECT 1 FROM COUVRIR cv WHERE cv.id_zone = a.id_zone AND cv.id_commune = :id_commune)';
            $params[':id_commune'] = $filters['id_commune'];
        }
        if (!empty($filters['id_zone'])) {
            $conditions[] = 'a.id_zone = :id_zone';
            $params[':id_zone'] = $filters['id_zone'];
        }
        if (!empty($filters['id_incident'])) {
            $conditions[] = 'a.id_incident = :id_incident';
            $params[':id_incident'] = $filters['id_incident'];
        }
        if (!empty($filters['type_alerte'])) {
            $conditions[] = 'a.type_alerte = :type_alerte';
            $params[':type_alerte'] = $filters['type_alerte'];
        }

        $sql = self::SELECT;
        if (!empty($conditions)) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' ORDER BY a.date_emission DESC, a.id_alerte DESC LIMIT :lim';

        $stmt = getDatabaseConnection()->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = getDatabaseConnection()->prepare(self::SELECT . ' WHERE a.id_alerte = :id');
        $stmt->execute([':id' => $id]);
        $alerte = $stmt->fetch();
        return $alerte === false ? null : $alerte;
    }

    public function create(array $data): int
    {
        $idZone = $data['id_zone'] ?? null;
        $idIncident = $data['id_incident'] ?? null;

        if ($idZone !== null) {
            $incidentDeZone = (new ZoneModel())->incidentDeZone($idZone);
            if ($incidentDeZone === null) {
                throw new HttpException('Donnees invalides.', 422, ['id_zone' => 'zone inconnue']);
            }
            // Une alerte ciblant une zone herite de l'incident de cette zone
            if ($idIncident === null) {
                $idIncident = $incidentDeZone;
            } elseif ($idIncident !== $incidentDeZone) {
                throw new HttpException('Donnees invalides.', 422, [
                    'id_incident' => 'la zone ciblee appartient a un autre incident',
                ]);
            }
        } elseif ($idIncident !== null && !(new IncidentModel())->exists($idIncident)) {
            throw new HttpException('Donnees invalides.', 422, ['id_incident' => 'incident inconnu']);
        }

        $pdo = getDatabaseConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO ALERTE (titre, message, type_alerte, date_emission, id_zone, id_incident)
             VALUES (:titre, :message, :type_alerte, NOW(), :id_zone, :id_incident)'
        );
        $stmt->execute([
            ':titre' => $data['titre'],
            ':message' => $data['message'],
            ':type_alerte' => $data['type_alerte'],
            ':id_zone' => $idZone,
            ':id_incident' => $idIncident,
        ]);
        return (int) $pdo->lastInsertId();
    }
}
