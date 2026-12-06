<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/CommuneModel.php';
require_once __DIR__ . '/../core/HttpException.php';
require_once __DIR__ . '/../core/Response.php';

class CommuneController
{
    /**
     * GET communes : referentiel pour les filtres et les formulaires (recherche par nom ou code postal).
     */
    public function index(): void
    {
        $q = trim((string) ($_GET['q'] ?? ''));
        if (mb_strlen($q) > 100) {
            throw new HttpException('Recherche trop longue (100 caracteres maximum).', 400);
        }
        Response::ok(['communes' => (new CommuneModel())->findAll($q)]);
    }
}
