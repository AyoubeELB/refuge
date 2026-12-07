<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/Response.php';
require_once __DIR__ . '/../core/HttpException.php';

class HistoriqueController
{
    /**
     * GET historique : journal d'audit global des modifications de centres (reserve ADMIN).
     */
    public function index(): void
    {
        Auth::requireRole('ADMIN');

        $limit = 100;
        if (isset($_GET['limit']) && $_GET['limit'] !== '') {
            $parsed = filter_var($_GET['limit'], FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1, 'max_range' => 300],
            ]);
            if ($parsed === false) {
                throw new HttpException('Parametre "limit" invalide (1 a 300).', 400);
            }
            $limit = $parsed;
        }

        $stmt = getDatabaseConnection()->prepare(
            'SELECT h.id_historique, h.date_action, h.type_action,
                    h.ancienne_valeur, h.nouvelle_valeur,
                    u.email AS agent, c.nom AS centre
             FROM HISTORIQUE_MAJ h
             INNER JOIN UTILISATEUR u ON u.id_utilisateur = h.id_utilisateur
             INNER JOIN CENTRE_HEBERGEMENT c ON c.id_centre = h.id_centre
             ORDER BY h.date_action DESC, h.id_historique DESC
             LIMIT :lim'
        );
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();

        Response::ok(['historique' => $stmt->fetchAll()]);
    }
}
