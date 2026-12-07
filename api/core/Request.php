<?php
declare(strict_types=1);

require_once __DIR__ . '/HttpException.php';

final class Request
{
    public static function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    /**
     * Corps JSON de la requete (POST / PUT). Leve une 400 si le JSON est invalide.
     */
    public static function json(): array
    {
        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            return [];
        }
        if (strlen($raw) > 1_000_000) {
            throw new HttpException('Corps de requete trop volumineux.', 413);
        }

        $data = json_decode($raw, true);
        if (!is_array($data)) {
            throw new HttpException('Corps JSON invalide.', 400);
        }
        return $data;
    }

    /**
     * Identifiant entier positif passe en parametre GET, ou null s'il est absent.
     */
    public static function queryId(string $name): ?int
    {
        if (!isset($_GET[$name]) || $_GET[$name] === '') {
            return null;
        }
        $id = filter_var($_GET[$name], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            throw new HttpException(sprintf('Parametre "%s" invalide.', $name), 400);
        }
        return $id;
    }
}
