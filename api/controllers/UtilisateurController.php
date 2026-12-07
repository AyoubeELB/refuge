<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/UtilisateurModel.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/Request.php';
require_once __DIR__ . '/../core/Response.php';
require_once __DIR__ . '/../core/Validator.php';

class UtilisateurController
{
    private UtilisateurModel $model;

    public function __construct()
    {
        $this->model = new UtilisateurModel();
    }

    /**
     * GET utilisateurs : liste des comptes (reserve ADMIN).
     */
    public function index(): void
    {
        Auth::requireRole('ADMIN');
        Response::ok(['utilisateurs' => $this->model->findAll()]);
    }

    /**
     * POST utilisateurs : creation d'un compte par un administrateur.
     */
    public function store(): void
    {
        Auth::requireRole('ADMIN');
        $v = new Validator(Request::json());
        $data = $v->email('email')
            ->password('mot_de_passe', 10)
            ->enum('role', Auth::ROLES, false)
            ->validated();

        $mdp = $data['mot_de_passe'];
        if (!preg_match('/[A-Za-z]/', $mdp) || !preg_match('/\d/', $mdp)) {
            $v->addError('mot_de_passe', 'doit contenir au moins une lettre et un chiffre')->validated();
        }
        if ($this->model->emailExiste($data['email'])) {
            throw new HttpException('Un compte existe deja avec cette adresse.', 409);
        }

        $role = $data['role'] ?? 'AGENT';
        $id = $this->model->create($data['email'], password_hash($mdp, PASSWORD_DEFAULT), $role);
        Response::ok(['utilisateur' => $this->model->findById($id)], 201);
    }

    /**
     * PUT/PATCH utilisateurs&id=X : modification du role d'un compte.
     */
    public function update(int $id): void
    {
        $admin = Auth::requireRole('ADMIN');
        $data = (new Validator(Request::json()))
            ->enum('role', Auth::ROLES)
            ->validated();

        if ($id === $admin['id_utilisateur'] && $data['role'] !== 'ADMIN') {
            throw new HttpException('Vous ne pouvez pas retirer votre propre role ADMIN.', 400);
        }

        if ($this->model->findById($id) === null) {
            throw new HttpException('Utilisateur introuvable.', 404);
        }

        $this->model->updateRole($id, $data['role']);
        Response::ok(['utilisateur' => $this->model->findById($id)]);
    }

    /**
     * DELETE utilisateurs&id=X : suppression d'un compte sans historique d'audit.
     */
    public function destroy(int $id): void
    {
        $admin = Auth::requireRole('ADMIN');
        if ($id === $admin['id_utilisateur']) {
            throw new HttpException('Impossible de supprimer votre propre compte administrateur ici.', 400);
        }

        if ($this->model->findById($id) === null) {
            throw new HttpException('Utilisateur introuvable.', 404);
        }

        if ($this->model->aDesHistoriques($id)) {
            throw new HttpException(
                'Suppression impossible : ce compte est reference dans le journal d audit.',
                409
            );
        }

        $this->model->delete($id);
        Response::ok(['message' => 'Compte supprime.']);
    }
}
