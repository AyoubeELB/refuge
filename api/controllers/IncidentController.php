<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class IncidentController
{
    public function index(): void
    {
        try {
            $pdo = getDatabaseConnection();
            $stmt = $pdo->prepare(
                'SELECT id_incident, reference, type_incident, gravite, description, date_debut, statut
                 FROM INCIDENT
                 WHERE statut <> :clos
                 ORDER BY date_debut DESC'
            );
            $stmt->execute([':clos' => 'CLOS']);
            echo json_encode(['status' => 'ok', 'incidents' => $stmt->fetchAll()], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            http_response_code(503);
            echo json_encode([
                'status' => 'error',
                'message' => 'Base de donnees indisponible.',
            ], JSON_UNESCAPED_UNICODE);
        }
    }
}
