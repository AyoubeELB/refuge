<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class CentreModel
{
    /**
     * Liste les centres d'hebergement avec filtres optionnels et tri par distance.
     */
    public function findAll(array $filters = []): array
    {
        $pdo = getDatabaseConnection();
        $conditions = [];
        $params = [];

        if (!empty($filters['statut'])) {
            $conditions[] = 'c.statut = :statut';
            $params[':statut'] = $filters['statut'];
        }
        if (!empty($filters['pmr'])) {
            $conditions[] = 'c.acces_pmr = 1';
        }
        if (!empty($filters['animaux'])) {
            $conditions[] = 'c.accueil_animaux = 1';
        }
        if (!empty($filters['sanitaires'])) {
            $conditions[] = 'c.sanitaires = 1';
        }
        if (!empty($filters['restauration'])) {
            $conditions[] = 'c.restauration = 1';
        }

        $sql = 'SELECT c.id_centre, c.nom, c.adresse, c.latitude, c.longitude,
                       c.capacite_max, c.places_disponibles, c.statut,
                       c.acces_pmr, c.accueil_animaux, c.sanitaires, c.restauration,
                       c.date_derniere_maj, co.nom AS commune, co.code_postal
                FROM CENTRE_HEBERGEMENT c
                INNER JOIN COMMUNE co ON co.id_commune = c.id_commune';

        if (!empty($conditions)) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' ORDER BY c.date_derniere_maj DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $centres = $stmt->fetchAll();

        if (isset($filters['lat'], $filters['lng'])) {
            $userLat = (float) $filters['lat'];
            $userLng = (float) $filters['lng'];
            foreach ($centres as &$centre) {
                $centre['distance_km'] = $this->calculateDistanceKm(
                    $userLat,
                    $userLng,
                    (float) $centre['latitude'],
                    (float) $centre['longitude']
                );
            }
            unset($centre);

            usort($centres, static fn (array $a, array $b): int => $a['distance_km'] <=> $b['distance_km']);
        }

        return $centres;
    }

    /**
     * Calcul de distance orthodromique (formule de Haversine) en kilometres.
     */
    private function calculateDistanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadiusKm = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return round(2 * $earthRadiusKm * asin(min(1.0, sqrt($a))), 2);
    }
}
