<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/config/env.php';

$route = $_GET['route'] ?? '';
$route = trim($route, '/');

switch ($route) {
    case 'health':
        echo json_encode([
            'status' => 'ok',
            'app' => 'REFUGE',
            'env' => env('APP_ENV', 'production'),
            'timestamp' => gmdate('c'),
        ], JSON_UNESCAPED_UNICODE);
        break;

    case 'centres':
        require_once __DIR__ . '/controllers/CentreController.php';
        (new CentreController())->index();
        break;

    case 'incidents':
        require_once __DIR__ . '/controllers/IncidentController.php';
        (new IncidentController())->index();
        break;

    case 'alertes':
        require_once __DIR__ . '/controllers/AlerteController.php';
        (new AlerteController())->index();
        break;

    default:
        http_response_code(404);
        echo json_encode([
            'status' => 'error',
            'message' => 'Route API introuvable.',
        ], JSON_UNESCAPED_UNICODE);
        break;
}
