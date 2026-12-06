<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/ZoneModel.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/Request.php';
require_once __DIR__ . '/../core/Response.php';
require_once __DIR__ . '/../core/Validator.php';

class ZoneController
{
    private ZoneModel $model;

    public function __construct()
    {
        $this->model = new ZoneModel();
    }

    /**
     * GET zones : zones des incidents actifs, filtrables par incident ou par commune.
     */
    public function index(): void
    {
        Response::ok(['zones' => $this->model->findActive([
            'id_incident' => Request::queryId('incident'),
            'id_commune' => Request::queryId('commune'),
        ])]);
    }

    public function show(int $id): void
    {
        $zone = $this->model->findById($id);
        if ($zone === null) {
            throw new HttpException('Zone introuvable.', 404);
        }
        Response::ok(['zone' => $zone]);
    }

    /**
     * POST zones : { nom_zone, type_zone, geometrie, id_incident, communes: [id...] }
     */
    public function store(): void
    {
        Auth::requireRole('AGENT', 'ADMIN');
        $data = $this->valider(Request::json(), true);
        $id = $this->model->create($data);
        Response::ok(['zone' => $this->model->findById($id)], 201);
    }

    public function update(int $id): void
    {
        Auth::requireRole('AGENT', 'ADMIN');
        $data = $this->valider(Request::json(), false);
        if (empty($data)) {
            throw new HttpException('Aucun champ a mettre a jour.', 422);
        }
        $this->model->update($id, $data);
        Response::ok(['zone' => $this->model->findById($id)]);
    }

    private function valider(array $input, bool $creation): array
    {
        // La geometrie peut arriver en objet GeoJSON : on la stocke sous forme de texte JSON
        if (isset($input['geometrie']) && is_array($input['geometrie'])) {
            $input['geometrie'] = json_encode($input['geometrie'], JSON_UNESCAPED_UNICODE);
        }

        $v = new Validator($input);
        $data = $v->string('nom_zone', 100, $creation)
            ->enum('type_zone', ZoneModel::TYPES, $creation)
            ->string('geometrie', 500000, $creation)
            ->int('id_incident', 1, PHP_INT_MAX, $creation)
            ->idList('communes')
            ->validated();

        if (isset($data['geometrie']) && !$this->geometrieValide($data['geometrie'])) {
            $v->addError('geometrie', 'GeoJSON (Polygon, MultiPolygon, Point...) ou WKT attendu')->validated();
        }
        return $data;
    }

    private function geometrieValide(string $geometrie): bool
    {
        if (preg_match('/^\s*(POINT|LINESTRING|POLYGON|MULTIPOLYGON)\s*\(/i', $geometrie)) {
            return true;
        }
        $geo = json_decode($geometrie, true);
        $types = ['Point', 'LineString', 'Polygon', 'MultiPolygon', 'Feature', 'FeatureCollection'];
        return is_array($geo) && isset($geo['type']) && in_array($geo['type'], $types, true);
    }
}
