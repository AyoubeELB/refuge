<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/CentreModel.php';

class CentreController
{
    public function index(): void
    {
        $filters = [
            'statut' => $_GET['statut'] ?? null,
            'pmr' => isset($_GET['pmr']) && $_GET['pmr'] === '1',
            'animaux' => isset($_GET['animaux']) && $_GET['animaux'] === '1',
            'sanitaires' => isset($_GET['sanitaires']) && $_GET['sanitaires'] === '1',
            'restauration' => isset($_GET['restauration']) && $_GET['restauration'] === '1',
        ];

        if (isset($_GET['lat'], $_GET['lng']) && is_numeric($_GET['lat']) && is_numeric($_GET['lng'])) {
            $filters['lat'] = (float) $_GET['lat'];
            $filters['lng'] = (float) $_GET['lng'];
        }

        try {
            $model = new CentreModel();
            $data = $model->findAll($filters);
            echo json_encode(['status' => 'ok', 'centres' => $data], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            http_response_code(503);
            echo json_encode([
                'status' => 'error',
                'message' => 'Base de donnees indisponible.',
            ], JSON_UNESCAPED_UNICODE);
        }
    }
}
