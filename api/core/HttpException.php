<?php
declare(strict_types=1);

/**
 * Erreur metier renvoyee telle quelle au client (validation, droits, ressource absente).
 */
class HttpException extends RuntimeException
{
    private array $erreurs;

    public function __construct(string $message, int $code = 400, array $erreurs = [])
    {
        parent::__construct($message, $code);
        $this->erreurs = $erreurs;
    }

    public function getErreurs(): array
    {
        return $this->erreurs;
    }
}
