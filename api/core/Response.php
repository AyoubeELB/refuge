<?php
declare(strict_types=1);

/**
 * Reponses JSON homogenes : { status: "ok", ... } ou { status: "error", message, erreurs? }.
 */
final class Response
{
    public static function ok(array $data = [], int $code = 200): void
    {
        http_response_code($code);
        echo json_encode(['status' => 'ok'] + $data, JSON_UNESCAPED_UNICODE);
    }

    public static function error(string $message, int $code = 400, array $erreurs = []): void
    {
        http_response_code($code);
        $body = ['status' => 'error', 'message' => $message];
        if (!empty($erreurs)) {
            $body['erreurs'] = $erreurs;
        }
        echo json_encode($body, JSON_UNESCAPED_UNICODE);
    }
}
