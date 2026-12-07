<?php
declare(strict_types=1);

require_once __DIR__ . '/HttpException.php';
require_once __DIR__ . '/../config/database.php';

/**
 * Session PHP securisee, jeton CSRF et controle des roles.
 * La consultation publique (centres, alertes, incidents) ne passe jamais par ici :
 * l'acces citoyen sans compte reste garanti.
 */
final class Auth
{
    public const ROLES = ['CITOYEN', 'AGENT', 'ADMIN'];
    private const INACTIVITE_MAX = 7200;

    private static ?array $user = null;
    private static bool $userLoaded = false;

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name('REFUGESESSID');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $https,
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        session_start();

        $now = time();
        if (isset($_SESSION['derniere_activite']) && $now - $_SESSION['derniere_activite'] > self::INACTIVITE_MAX) {
            $_SESSION = [];
            session_regenerate_id(true);
        }
        $_SESSION['derniere_activite'] = $now;
    }

    public static function csrfToken(): string
    {
        self::startSession();
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    /**
     * Toute requete qui modifie des donnees doit renvoyer le jeton dans l'en-tete X-CSRF-Token.
     */
    public static function verifyCsrf(): void
    {
        self::startSession();
        $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        $expected = $_SESSION['csrf'] ?? '';
        if (!is_string($sent) || $expected === '' || !hash_equals($expected, $sent)) {
            throw new HttpException('Jeton CSRF invalide ou manquant.', 403);
        }
    }

    public static function login(array $user): void
    {
        self::startSession();
        // Nouvel identifiant de session pour empecher la fixation de session
        session_regenerate_id(true);
        $_SESSION['id_utilisateur'] = (int) $user['id_utilisateur'];
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        self::$user = null;
        self::$userLoaded = false;
    }

    public static function logout(): void
    {
        self::startSession();
        $_SESSION = [];
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 3600,
            'path' => $params['path'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'],
        ]);
        session_destroy();
        self::$user = null;
        self::$userLoaded = true;
    }

    /**
     * Utilisateur connecte, relu en base a chaque requete pour tenir compte d'un changement de role.
     */
    public static function user(): ?array
    {
        if (self::$userLoaded) {
            return self::$user;
        }
        self::$userLoaded = true;
        self::startSession();

        if (empty($_SESSION['id_utilisateur'])) {
            return null;
        }

        $stmt = getDatabaseConnection()->prepare(
            'SELECT id_utilisateur, email, role, date_creation
             FROM UTILISATEUR
             WHERE id_utilisateur = :id'
        );
        $stmt->execute([':id' => (int) $_SESSION['id_utilisateur']]);
        $user = $stmt->fetch();

        if ($user === false) {
            unset($_SESSION['id_utilisateur']);
            return null;
        }

        $user['id_utilisateur'] = (int) $user['id_utilisateur'];
        self::$user = $user;
        return $user;
    }

    /**
     * Exige un utilisateur connecte possedant l'un des roles donnes.
     */
    public static function requireRole(string ...$roles): array
    {
        $user = self::user();
        if ($user === null) {
            throw new HttpException('Authentification requise.', 401);
        }
        if (!in_array($user['role'], $roles, true)) {
            throw new HttpException('Droits insuffisants pour cette action.', 403);
        }
        return $user;
    }
}
