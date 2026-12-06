<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/HttpException.php';

class CentreModel
{
    public const STATUTS = ['OUVERT', 'FERME', 'COMPLET'];
    public const SERVICES = ['acces_pmr', 'accueil_animaux', 'sanitaires', 'restauration'];

    private const COLONNES = 'c.id_centre, c.nom, c.adresse, c.latitude, c.longitude,
                       c.capacite_max, c.places_disponibles, c.statut,
                       c.acces_pmr, c.accueil_animaux, c.sanitaires, c.restauration,
                       c.date_derniere_maj, c.id_commune, co.nom AS commune, co.code_postal';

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
        if (!empty($filters['id_commune'])) {
            $conditions[] = 'c.id_commune = :id_commune';
            $params[':id_commune'] = $filters['id_commune'];
        }
        if (!empty($filters['q'])) {
            // Recherche texte sur le nom du centre, la commune ou le code postal
            $like = '%' . addcslashes($filters['q'], '%_\\') . '%';
            $conditions[] = '(c.nom LIKE :q1 OR co.nom LIKE :q2 OR co.code_postal LIKE :q3)';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
        }
        if (!empty($filters['places_min'])) {
            $conditions[] = 'c.places_disponibles >= :places_min';
            $params[':places_min'] = $filters['places_min'];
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

        $sql = 'SELECT ' . self::COLONNES . '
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

            if (!empty($filters['rayon_km'])) {
                $rayon = (float) $filters['rayon_km'];
                $centres = array_values(array_filter(
                    $centres,
                    static fn (array $c): bool => $c['distance_km'] <= $rayon
                ));
            }

            usort($centres, static fn (array $a, array $b): int => $a['distance_km'] <=> $b['distance_km']);
        }

        return $centres;
    }

    public function findById(int $id): ?array
    {
        $stmt = getDatabaseConnection()->prepare(
            'SELECT ' . self::COLONNES . '
             FROM CENTRE_HEBERGEMENT c
             INNER JOIN COMMUNE co ON co.id_commune = c.id_commune
             WHERE c.id_centre = :id'
        );
        $stmt->execute([':id' => $id]);
        $centre = $stmt->fetch();
        return $centre === false ? null : $centre;
    }

    /**
     * Dernieres entrees du journal pour un centre (sans l'e-mail des agents, minimisation RGPD).
     */
    public function findHistorique(int $id, int $limit = 20): array
    {
        $stmt = getDatabaseConnection()->prepare(
            'SELECT h.id_historique, h.date_action, h.type_action, h.ancienne_valeur,
                    h.nouvelle_valeur, u.role AS role_auteur
             FROM HISTORIQUE_MAJ h
             INNER JOIN UTILISATEUR u ON u.id_utilisateur = h.id_utilisateur
             WHERE h.id_centre = :id
             ORDER BY h.date_action DESC, h.id_historique DESC
             LIMIT :lim'
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function create(array $data, int $idUtilisateur): int
    {
        $pdo = getDatabaseConnection();
        $this->assertCommuneExiste($data['id_commune']);

        $data += ['acces_pmr' => 0, 'accueil_animaux' => 0, 'sanitaires' => 1, 'restauration' => 0];
        $data['statut'] = $this->statutCoherent($data['statut'] ?? 'FERME', $data['places_disponibles'], false);

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO CENTRE_HEBERGEMENT
                    (nom, adresse, latitude, longitude, capacite_max, places_disponibles, statut,
                     acces_pmr, accueil_animaux, sanitaires, restauration, date_derniere_maj, id_commune)
                 VALUES
                    (:nom, :adresse, :latitude, :longitude, :capacite_max, :places_disponibles, :statut,
                     :acces_pmr, :accueil_animaux, :sanitaires, :restauration, NOW(), :id_commune)'
            );
            $stmt->execute([
                ':nom' => $data['nom'],
                ':adresse' => $data['adresse'],
                ':latitude' => $data['latitude'],
                ':longitude' => $data['longitude'],
                ':capacite_max' => $data['capacite_max'],
                ':places_disponibles' => $data['places_disponibles'],
                ':statut' => $data['statut'],
                ':acces_pmr' => $data['acces_pmr'],
                ':accueil_animaux' => $data['accueil_animaux'],
                ':sanitaires' => $data['sanitaires'],
                ':restauration' => $data['restauration'],
                ':id_commune' => $data['id_commune'],
            ]);
            $id = (int) $pdo->lastInsertId();

            $this->journaliser($id, $idUtilisateur, 'CREATION_CENTRE', null, sprintf(
                'places=%d/%d;statut=%s',
                $data['places_disponibles'],
                $data['capacite_max'],
                $data['statut']
            ));

            $pdo->commit();
            return $id;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Mise a jour partielle d'un centre. Chaque changement sensible (places, statut, capacite,
     * services) ajoute une ligne dans HISTORIQUE_MAJ dans la meme transaction.
     */
    public function update(int $id, array $data, int $idUtilisateur): void
    {
        $pdo = getDatabaseConnection();
        if (isset($data['id_commune'])) {
            $this->assertCommuneExiste($data['id_commune']);
        }

        $pdo->beginTransaction();
        try {
            // Verrouillage de la ligne pour eviter deux mises a jour de places concurrentes
            $stmt = $pdo->prepare('SELECT * FROM CENTRE_HEBERGEMENT WHERE id_centre = :id FOR UPDATE');
            $stmt->execute([':id' => $id]);
            $actuel = $stmt->fetch();
            if ($actuel === false) {
                throw new HttpException('Centre introuvable.', 404);
            }

            $nouveau = array_merge($actuel, $data);
            $capacite = (int) $nouveau['capacite_max'];
            $places = (int) $nouveau['places_disponibles'];
            if ($places > $capacite) {
                throw new HttpException('Donnees invalides.', 422, [
                    'places_disponibles' => 'ne peut pas depasser la capacite maximale (' . $capacite . ')',
                ]);
            }
            $nouveau['statut'] = $this->statutCoherent(
                (string) $nouveau['statut'],
                $places,
                !array_key_exists('statut', $data)
            );

            $champs = ['nom', 'adresse', 'latitude', 'longitude', 'capacite_max', 'places_disponibles',
                'statut', 'acces_pmr', 'accueil_animaux', 'sanitaires', 'restauration', 'id_commune'];
            $sets = [];
            $params = [':id' => $id];
            foreach ($champs as $champ) {
                $sets[] = $champ . ' = :' . $champ;
                $params[':' . $champ] = $nouveau[$champ];
            }
            $sql = 'UPDATE CENTRE_HEBERGEMENT SET ' . implode(', ', $sets)
                . ', date_derniere_maj = NOW() WHERE id_centre = :id';
            $pdo->prepare($sql)->execute($params);

            $this->journaliserDifferences($id, $idUtilisateur, $actuel, $nouveau);

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    private function journaliserDifferences(int $id, int $idUtilisateur, array $avant, array $apres): void
    {
        $suivis = [
            'places_disponibles' => 'MODIF_PLACES',
            'statut' => 'MODIF_STATUT',
            'capacite_max' => 'MODIF_CAPACITE',
        ];
        foreach ($suivis as $champ => $type) {
            if ((string) $avant[$champ] !== (string) $apres[$champ]) {
                $this->journaliser($id, $idUtilisateur, $type, (string) $avant[$champ], (string) $apres[$champ]);
            }
        }

        $servicesAvant = $this->resumeServices($avant);
        $servicesApres = $this->resumeServices($apres);
        if ($servicesAvant !== $servicesApres) {
            $this->journaliser($id, $idUtilisateur, 'MODIF_SERVICES', $servicesAvant, $servicesApres);
        }

        // Les coordonnees sont comparees en flottant car la base renvoie "43.610769" et le client 43.610769
        $modifiees = [];
        foreach (['nom', 'adresse', 'id_commune'] as $champ) {
            if ((string) $avant[$champ] !== (string) $apres[$champ]) {
                $modifiees[] = $champ;
            }
        }
        foreach (['latitude', 'longitude'] as $champ) {
            if (abs((float) $avant[$champ] - (float) $apres[$champ]) > 0.0000005) {
                $modifiees[] = $champ;
            }
        }
        if (!empty($modifiees)) {
            $this->journaliser($id, $idUtilisateur, 'MODIF_INFOS', null, implode(',', $modifiees));
        }
    }

    private function journaliser(int $idCentre, int $idUtilisateur, string $type, ?string $ancienne, string $nouvelle): void
    {
        $stmt = getDatabaseConnection()->prepare(
            'INSERT INTO HISTORIQUE_MAJ (date_action, type_action, ancienne_valeur, nouvelle_valeur, id_utilisateur, id_centre)
             VALUES (NOW(), :type, :ancienne, :nouvelle, :id_utilisateur, :id_centre)'
        );
        $stmt->execute([
            ':type' => $type,
            ':ancienne' => $ancienne === null ? null : mb_substr($ancienne, 0, 255),
            ':nouvelle' => mb_substr($nouvelle, 0, 255),
            ':id_utilisateur' => $idUtilisateur,
            ':id_centre' => $idCentre,
        ]);
    }

    private function resumeServices(array $centre): string
    {
        $parts = [];
        foreach (self::SERVICES as $service) {
            $parts[] = $service . '=' . (int) $centre[$service];
        }
        return implode(';', $parts);
    }

    /**
     * Regle metier : un centre ouvert sans place libre passe COMPLET, et un centre COMPLET
     * qui retrouve des places repasse OUVERT si l'agent n'a pas impose un autre statut.
     */
    private function statutCoherent(string $statut, int $places, bool $statutAuto): string
    {
        if ($places === 0 && $statut === 'OUVERT') {
            return 'COMPLET';
        }
        if ($statutAuto && $places > 0 && $statut === 'COMPLET') {
            return 'OUVERT';
        }
        return $statut;
    }

    private function assertCommuneExiste(int $idCommune): void
    {
        $stmt = getDatabaseConnection()->prepare('SELECT 1 FROM COMMUNE WHERE id_commune = :id');
        $stmt->execute([':id' => $idCommune]);
        if ($stmt->fetchColumn() === false) {
            throw new HttpException('Donnees invalides.', 422, ['id_commune' => 'commune inconnue']);
        }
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
