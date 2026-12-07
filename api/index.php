<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

require_once __DIR__ . '/config/env.php';
require_once __DIR__ . '/core/HttpException.php';
require_once __DIR__ . '/core/Request.php';
require_once __DIR__ . '/core/Response.php';
require_once __DIR__ . '/core/Auth.php';

/*
 * Routes REST : index.php?route=<ressource>[&id=<id>]
 *   GET  -> liste (ou detail si id)   POST -> creation   PUT / PATCH -> mise a jour (id requis)
 */
$ressources = [
    'centres' => 'CentreController',
    'incidents' => 'IncidentController',
    'zones' => 'ZoneController',
    'alertes' => 'AlerteController',
    'communes' => 'CommuneController',
    'utilisateurs' => 'UtilisateurController',
    'historique' => 'HistoriqueController',
];

$route = trim((string) ($_GET['route'] ?? ''), '/');
$method = Request::method();

try {
    if (!in_array($method, ['GET', 'HEAD'], true)) {
        Auth::verifyCsrf();
    }

    if ($route === 'health') {
        Response::ok([
            'app' => 'REFUGE',
            'env' => env('APP_ENV', 'production'),
            'timestamp' => gmdate('c'),
        ]);
    } elseif (str_starts_with($route, 'auth/')) {
        require_once __DIR__ . '/controllers/AuthController.php';
        $auth = new AuthController();
        $actions = [
            'GET auth/csrf' => 'csrf',
            'GET auth/me' => 'me',
            'DELETE auth/me' => 'deleteMe',
            'POST auth/login' => 'login',
            'POST auth/register' => 'register',
            'POST auth/logout' => 'logout',
            'GET auth/communes' => 'communes',
            'POST auth/communes' => 'addCommune',
            'DELETE auth/communes' => 'removeCommune',
        ];
        $cle = ($method === 'HEAD' ? 'GET' : $method) . ' ' . $route;
        if (!isset($actions[$cle])) {
            throw new HttpException('Route API introuvable.', 404);
        }
        $auth->{$actions[$cle]}();
    } elseif (isset($ressources[$route])) {
        $classe = $ressources[$route];
        require_once __DIR__ . '/controllers/' . $classe . '.php';
        $controller = new $classe();
        $id = Request::queryId('id');

        if (($method === 'GET' || $method === 'HEAD') && $id === null) {
            $controller->index();
        } elseif (($method === 'GET' || $method === 'HEAD') && method_exists($controller, 'show')) {
            $controller->show($id);
        } elseif ($method === 'POST' && $id === null && method_exists($controller, 'store')) {
            $controller->store();
        } elseif (in_array($method, ['PUT', 'PATCH'], true) && $id !== null && method_exists($controller, 'update')) {
            $controller->update($id);
        } elseif ($method === 'DELETE' && $id !== null && method_exists($controller, 'destroy')) {
            $controller->destroy($id);
        } else {
            header('Allow: ' . ($route === 'communes' || $route === 'historique' ? 'GET' : 'GET, POST, PUT, PATCH, DELETE'));
            throw new HttpException('Methode non autorisee pour cette route.', 405);
        }
    } else {
        throw new HttpException('Route API introuvable.', 404);
    }
} catch (HttpException $e) {
    Response::error($e->getMessage(), $e->getCode(), $e->getErreurs());
} catch (PDOException $e) {
    error_log('[REFUGE] PDO : ' . $e->getMessage());
    Response::error('Base de donnees indisponible.', 503);
} catch (Throwable $e) {
    error_log('[REFUGE] ' . $e::class . ' : ' . $e->getMessage());
    Response::error('Erreur interne du serveur.', 500);
}
