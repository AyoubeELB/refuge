<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/CentreModel.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/Request.php';
require_once __DIR__ . '/../core/Response.php';
require_once __DIR__ . '/../core/Validator.php';

class CentreController
{
    private CentreModel $model;

    public function __construct()
    {
        $this->model = new CentreModel();
    }

    /**
     * GET centres : liste publique filtrable, triee par distance si lat/lng sont fournis.
     */
    public function index(): void
    {
        $filters = [
            'pmr' => ($_GET['pmr'] ?? '') === '1',
            'animaux' => ($_GET['animaux'] ?? '') === '1',
            'sanitaires' => ($_GET['sanitaires'] ?? '') === '1',
            'restauration' => ($_GET['restauration'] ?? '') === '1',
            'id_commune' => Request::queryId('commune'),
        ];

        $statut = $_GET['statut'] ?? '';
        if ($statut !== '') {
            if (!in_array($statut, CentreModel::STATUTS, true)) {
                throw new HttpException('Parametre "statut" invalide.', 400);
            }
            $filters['statut'] = $statut;
        }

        $q = trim((string) ($_GET['q'] ?? ''));
        if ($q !== '') {
            if (mb_strlen($q) > 100) {
                throw new HttpException('Recherche trop longue (100 caracteres maximum).', 400);
            }
            $filters['q'] = $q;
        }

        if (isset($_GET['places_min']) && $_GET['places_min'] !== '') {
            $placesMin = filter_var($_GET['places_min'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
            if ($placesMin === false) {
                throw new HttpException('Parametre "places_min" invalide.', 400);
            }
            $filters['places_min'] = $placesMin;
        }

        // Position transmise uniquement apres consentement explicite cote front (RGPD), jamais stockee
        if (isset($_GET['lat'], $_GET['lng'])) {
            $lat = filter_var($_GET['lat'], FILTER_VALIDATE_FLOAT);
            $lng = filter_var($_GET['lng'], FILTER_VALIDATE_FLOAT);
            if ($lat === false || $lng === false || abs($lat) > 90 || abs($lng) > 180) {
                throw new HttpException('Coordonnees GPS invalides.', 400);
            }
            $filters['lat'] = $lat;
            $filters['lng'] = $lng;

            if (isset($_GET['rayon_km']) && $_GET['rayon_km'] !== '') {
                $rayon = filter_var($_GET['rayon_km'], FILTER_VALIDATE_FLOAT);
                if ($rayon === false || $rayon <= 0 || $rayon > 500) {
                    throw new HttpException('Parametre "rayon_km" invalide (0 a 500).', 400);
                }
                $filters['rayon_km'] = $rayon;
            }
        }

        Response::ok(['centres' => $this->model->findAll($filters)]);
    }

    /**
     * GET centres&id=X : fiche detaillee avec les dernieres mises a jour.
     */
    public function show(int $id): void
    {
        $centre = $this->model->findById($id);
        if ($centre === null) {
            throw new HttpException('Centre introuvable.', 404);
        }
        Response::ok([
            'centre' => $centre,
            'historique' => $this->model->findHistorique($id),
        ]);
    }

    /**
     * POST centres : creation par un agent ou un administrateur.
     */
    public function store(): void
    {
        $user = Auth::requireRole('AGENT', 'ADMIN');
        $v = $this->validateur(Request::json(), true);
        $data = $v->validated();

        if ($data['places_disponibles'] > $data['capacite_max']) {
            $v->addError('places_disponibles', 'ne peut pas depasser la capacite maximale')->validated();
        }

        $id = $this->model->create($data, $user['id_utilisateur']);
        Response::ok(['centre' => $this->model->findById($id)], 201);
    }

    /**
     * PUT centres&id=X : mise a jour partielle (statut, places, services, infos).
     */
    public function update(int $id): void
    {
        $user = Auth::requireRole('AGENT', 'ADMIN');
        $data = $this->validateur(Request::json(), false)->validated();
        if (empty($data)) {
            throw new HttpException('Aucun champ a mettre a jour.', 422);
        }

        $this->model->update($id, $data, $user['id_utilisateur']);
        Response::ok(['centre' => $this->model->findById($id)]);
    }

    private function validateur(array $input, bool $creation): Validator
    {
        $v = new Validator($input);
        $v->string('nom', 150, $creation)
            ->string('adresse', 255, $creation)
            ->float('latitude', -90, 90, $creation)
            ->float('longitude', -180, 180, $creation)
            ->int('capacite_max', 1, 100000, $creation)
            ->int('places_disponibles', 0, 100000, $creation)
            ->int('id_commune', 1, PHP_INT_MAX, $creation)
            ->enum('statut', CentreModel::STATUTS, false);
        foreach (CentreModel::SERVICES as $service) {
            $v->bool($service);
        }
        return $v;
    }
}
