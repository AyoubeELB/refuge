<?php
declare(strict_types=1);

require_once __DIR__ . '/HttpException.php';

/**
 * Validation stricte des entrees JSON.
 * Seuls les champs declares sont conserves : tout champ inconnu est ignore.
 * Un champ facultatif absent n'apparait pas dans validated() (utile pour les mises a jour partielles).
 */
final class Validator
{
    private array $data;
    private array $clean = [];
    private array $erreurs = [];

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function string(string $field, int $max, bool $required = true, int $min = 1): self
    {
        if (!$this->present($field, $required)) {
            return $this;
        }
        $value = $this->data[$field];
        if (!is_string($value)) {
            return $this->fail($field, 'doit etre une chaine de caracteres');
        }
        $value = trim($value);
        $length = mb_strlen($value);
        if ($length < $min || $length > $max) {
            return $this->fail($field, sprintf('doit contenir entre %d et %d caracteres', $min, $max));
        }
        $this->clean[$field] = $value;
        return $this;
    }

    public function int(string $field, int $min, int $max, bool $required = true): self
    {
        if (!$this->present($field, $required)) {
            return $this;
        }
        $value = filter_var($this->data[$field], FILTER_VALIDATE_INT, [
            'options' => ['min_range' => $min, 'max_range' => $max],
        ]);
        if ($value === false || is_bool($this->data[$field])) {
            return $this->fail($field, sprintf('doit etre un entier entre %d et %d', $min, $max));
        }
        $this->clean[$field] = $value;
        return $this;
    }

    public function float(string $field, float $min, float $max, bool $required = true): self
    {
        if (!$this->present($field, $required)) {
            return $this;
        }
        $raw = $this->data[$field];
        if (is_bool($raw) || !is_numeric($raw)) {
            return $this->fail($field, 'doit etre un nombre');
        }
        $value = (float) $raw;
        if ($value < $min || $value > $max) {
            return $this->fail($field, sprintf('doit etre compris entre %s et %s', $min, $max));
        }
        $this->clean[$field] = $value;
        return $this;
    }

    public function enum(string $field, array $allowed, bool $required = true): self
    {
        if (!$this->present($field, $required)) {
            return $this;
        }
        $value = $this->data[$field];
        if (!is_string($value) || !in_array($value, $allowed, true)) {
            return $this->fail($field, 'valeur autorisee : ' . implode(', ', $allowed));
        }
        $this->clean[$field] = $value;
        return $this;
    }

    public function bool(string $field, bool $required = false): self
    {
        if (!$this->present($field, $required)) {
            return $this;
        }
        $value = $this->data[$field];
        if ($value === true || $value === 1 || $value === '1') {
            $this->clean[$field] = 1;
        } elseif ($value === false || $value === 0 || $value === '0') {
            $this->clean[$field] = 0;
        } else {
            $this->fail($field, 'doit etre un booleen');
        }
        return $this;
    }

    public function email(string $field): self
    {
        if (!$this->present($field, true)) {
            return $this;
        }
        $value = $this->data[$field];
        if (!is_string($value) || mb_strlen($value) > 150) {
            return $this->fail($field, 'adresse e-mail invalide');
        }
        $value = mb_strtolower(trim($value));
        if (filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            return $this->fail($field, 'adresse e-mail invalide');
        }
        $this->clean[$field] = $value;
        return $this;
    }

    /**
     * Mot de passe conserve tel quel (pas de trim). Limite a 72 octets, taille maximale prise en compte par bcrypt.
     */
    public function password(string $field, int $min = 1): self
    {
        if (!$this->present($field, true)) {
            return $this;
        }
        $value = $this->data[$field];
        if (!is_string($value) || mb_strlen($value) < $min || strlen($value) > 72) {
            return $this->fail($field, sprintf('doit contenir entre %d et 72 caracteres', $min));
        }
        $this->clean[$field] = $value;
        return $this;
    }

    public function datetime(string $field, bool $required = true): self
    {
        if (!$this->present($field, $required)) {
            return $this;
        }
        $value = $this->data[$field];
        $date = is_string($value) ? DateTime::createFromFormat('Y-m-d H:i:s', $value) : false;
        if ($date === false || $date->format('Y-m-d H:i:s') !== $value) {
            return $this->fail($field, 'format attendu : AAAA-MM-JJ HH:MM:SS');
        }
        $this->clean[$field] = $value;
        return $this;
    }

    /**
     * Liste d'identifiants entiers positifs, sans doublon.
     */
    public function idList(string $field, bool $required = false): self
    {
        if (!$this->present($field, $required)) {
            return $this;
        }
        $value = $this->data[$field];
        if (!is_array($value) || count($value) > 100) {
            return $this->fail($field, 'doit etre une liste d\'identifiants');
        }
        $ids = [];
        foreach ($value as $item) {
            $id = filter_var($item, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id === false || is_bool($item)) {
                return $this->fail($field, 'doit etre une liste d\'identifiants');
            }
            $ids[$id] = $id;
        }
        $this->clean[$field] = array_values($ids);
        return $this;
    }

    /**
     * Ajoute une erreur calculee par l'appelant (regle metier entre plusieurs champs).
     */
    public function addError(string $field, string $message): self
    {
        return $this->fail($field, $message);
    }

    /**
     * Retourne les champs valides ou leve une 422 avec le detail des erreurs.
     */
    public function validated(): array
    {
        if (!empty($this->erreurs)) {
            throw new HttpException('Donnees invalides.', 422, $this->erreurs);
        }
        return $this->clean;
    }

    private function present(string $field, bool $required): bool
    {
        $exists = array_key_exists($field, $this->data) && $this->data[$field] !== null;
        if (!$exists && $required) {
            $this->erreurs[$field] = 'champ obligatoire';
        }
        return $exists;
    }

    private function fail(string $field, string $message): self
    {
        $this->erreurs[$field] = $message;
        return $this;
    }
}
