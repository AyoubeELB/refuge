<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class AlerteController
{
    public function index(): void
    {
        try {
            $pdo = getDatabaseConnection();
            $stmt = $pdo->prepare(
                'SELECT a.id_alerte, a.titre, a.message, a.type_alerte, a.date_emission,
                        z.nom_zone, i.reference AS incident_ref
                 FROM ALERTE a
                 LEFT JOIN ZONE_GEOGRAPHIQUE z ON z.id_zone = a.id_zone
                 LEFT JOIN INCIDENT i ON i.id_incident = a.id_incident
                 ORDER BY a.date_emission DESC
                 LIMIT 50'
            );
            $stmt->execute();
            echo json_encode(['status' => 'ok', 'alertes' => $stmt->fetchAll()], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            http_response_code(503);
            echo json_encode([
                'status' => 'error',
                'message' => 'Base de donnees indisponible.',
            ], JSON_UNESCAPED_UNICODE);
        }
    }
}
