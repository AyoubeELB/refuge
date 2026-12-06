<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/AlerteModel.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/Request.php';
require_once __DIR__ . '/../core/Response.php';
require_once __DIR__ . '/../core/Validator.php';

class AlerteController
{
    private AlerteModel $model;

    public function __construct()
    {
        $this->model = new AlerteModel();
    }

    /**
     * GET alertes : liste publique, filtrable par commune, zone, incident ou type.
     */
    public function index(): void
    {
        $filters = [
            'id_commune' => Request::queryId('commune'),
            'id_zone' => Request::queryId('zone'),
            'id_incident' => Request::queryId('incident'),
        ];

        $type = $_GET['type'] ?? '';
        if ($type !== '') {
            if (!in_array($type, AlerteModel::TYPES, true)) {
                throw new HttpException('Parametre "type" invalide.', 400);
            }
            $filters['type_alerte'] = $type;
        }

        $limit = 50;
        if (isset($_GET['limit']) && $_GET['limit'] !== '') {
            $limit = filter_var($_GET['limit'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 200]]);
            if ($limit === false) {
                throw new HttpException('Parametre "limit" invalide (1 a 200).', 400);
            }
        }

        Response::ok(['alertes' => $this->model->findAll($filters, $limit)]);
    }

    public function show(int $id): void
    {
        $alerte = $this->model->findById($id);
        if ($alerte === null) {
            throw new HttpException('Alerte introuvable.', 404);
        }
        Response::ok(['alerte' => $alerte]);
    }

    /**
     * POST alertes : publication d'une alerte par un agent.
     */
    public function store(): void
    {
        Auth::requireRole('AGENT', 'ADMIN');
        $data = (new Validator(Request::json()))
            ->string('titre', 150, true, 3)
            ->string('message', 5000, true, 3)
            ->enum('type_alerte', AlerteModel::TYPES)
            ->int('id_zone', 1, PHP_INT_MAX, false)
            ->int('id_incident', 1, PHP_INT_MAX, false)
            ->validated();

        $id = $this->model->create($data);
        Response::ok(['alerte' => $this->model->findById($id)], 201);
    }
}
