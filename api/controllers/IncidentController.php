<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/IncidentModel.php';
require_once __DIR__ . '/../models/ZoneModel.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/Request.php';
require_once __DIR__ . '/../core/Response.php';
require_once __DIR__ . '/../core/Validator.php';

class IncidentController
{
    private IncidentModel $model;

    public function __construct()
    {
        $this->model = new IncidentModel();
    }

    /**
     * GET incidents : incidents actifs (non clos), filtrables par statut et gravite.
     */
    public function index(): void
    {
        $filters = [];
        foreach (['statut' => IncidentModel::STATUTS, 'gravite' => IncidentModel::GRAVITES] as $param => $allowed) {
            $value = $_GET[$param] ?? '';
            if ($value === '') {
                continue;
            }
            if (!in_array($value, $allowed, true)) {
                throw new HttpException(sprintf('Parametre "%s" invalide.', $param), 400);
            }
            $filters[$param] = $value;
        }

        Response::ok(['incidents' => $this->model->findActive($filters)]);
    }

    /**
     * GET incidents&id=X : detail d'un incident avec ses zones.
     */
    public function show(int $id): void
    {
        $incident = $this->model->findById($id);
        if ($incident === null) {
            throw new HttpException('Incident introuvable.', 404);
        }
        Response::ok([
            'incident' => $incident,
            'zones' => (new ZoneModel())->findActive(['id_incident' => $id]),
        ]);
    }

    /**
     * POST incidents : declaration d'un incident par un agent.
     */
    public function store(): void
    {
        Auth::requireRole('AGENT', 'ADMIN');
        $v = new Validator(Request::json());
        $data = $v->string('reference', 50, false, 3)
            ->string('type_incident', 100)
            ->enum('gravite', IncidentModel::GRAVITES)
            ->string('description', 5000, false, 0)
            ->datetime('date_debut', false)
            ->enum('statut', IncidentModel::STATUTS, false)
            ->validated();

        if (isset($data['reference']) && !preg_match('/^[A-Z0-9-]+$/', $data['reference'])) {
            $v->addError('reference', 'lettres majuscules, chiffres et tirets uniquement')->validated();
        }

        $id = $this->model->create($data);
        Response::ok(['incident' => $this->model->findById($id)], 201);
    }

    /**
     * PUT incidents&id=X : mise a jour (gravite, statut, description...).
     * La reference n'est pas modifiable : elle sert d'identifiant operationnel.
     */
    public function update(int $id): void
    {
        Auth::requireRole('AGENT', 'ADMIN');
        $data = (new Validator(Request::json()))
            ->string('type_incident', 100, false)
            ->enum('gravite', IncidentModel::GRAVITES, false)
            ->string('description', 5000, false, 0)
            ->datetime('date_debut', false)
            ->enum('statut', IncidentModel::STATUTS, false)
            ->validated();

        if (empty($data)) {
            throw new HttpException('Aucun champ a mettre a jour.', 422);
        }

        $this->model->update($id, $data);
        Response::ok(['incident' => $this->model->findById($id)]);
    }
}
