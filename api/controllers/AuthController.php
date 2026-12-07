<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/UtilisateurModel.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/Request.php';
require_once __DIR__ . '/../core/Response.php';
require_once __DIR__ . '/../core/Validator.php';

/**
 * Comptes facultatifs : la consultation des centres et alertes ne demande jamais de connexion.
 */
class AuthController
{
    // Empreinte factice : un e-mail inconnu prend le meme temps de reponse qu'un mauvais mot de passe
    private const HASH_LEURRE = '$2y$12$Eo7QYmMK4PxFApgIeQQwSeZwCpwYOqI4yqfat6DCXrOIwfZuMF2em';

    private UtilisateurModel $model;

    public function __construct()
    {
        $this->model = new UtilisateurModel();
    }

    /**
     * GET auth/csrf : jeton a renvoyer dans l'en-tete X-CSRF-Token de chaque POST / PUT.
     */
    public function csrf(): void
    {
        Response::ok(['csrf' => Auth::csrfToken()]);
    }

    /**
     * GET auth/me : utilisateur connecte (ou null) et jeton CSRF courant.
     */
    public function me(): void
    {
        Response::ok(['utilisateur' => Auth::user(), 'csrf' => Auth::csrfToken()]);
    }

    /**
     * POST auth/login : { email, mot_de_passe }
     */
    public function login(): void
    {
        $input = Request::json();
        $data = (new Validator($input))
            ->email('email')
            ->password('mot_de_passe')
            ->validated();

        $user = $this->model->findByEmailForLogin($data['email']);
        $hash = $user['mot_de_passe_hash'] ?? self::HASH_LEURRE;
        $valide = password_verify($data['mot_de_passe'], $hash);

        if ($user === null || !$valide) {
            // Message volontairement identique pour ne pas reveler quels e-mails ont un compte
            throw new HttpException('Identifiants incorrects.', 401);
        }

        if (password_needs_rehash($user['mot_de_passe_hash'], PASSWORD_DEFAULT)) {
            $this->model->updateHash((int) $user['id_utilisateur'], password_hash($data['mot_de_passe'], PASSWORD_DEFAULT));
        }

        Auth::login($user);
        Response::ok(['utilisateur' => Auth::user(), 'csrf' => Auth::csrfToken()]);
    }

    /**
     * POST auth/register : creation d'un compte CITOYEN (les roles AGENT et ADMIN sont attribues
     * uniquement par un administrateur, jamais a l'inscription).
     */
    public function register(): void
    {
        $v = new Validator(Request::json());
        $data = $v->email('email')
            ->password('mot_de_passe', 10)
            ->validated();

        $mdp = $data['mot_de_passe'];
        if (!preg_match('/[A-Za-z]/', $mdp) || !preg_match('/\d/', $mdp)) {
            $v->addError('mot_de_passe', 'doit contenir au moins une lettre et un chiffre')->validated();
        }
        if ($this->model->emailExiste($data['email'])) {
            throw new HttpException('Un compte existe deja avec cette adresse.', 409);
        }

        $id = $this->model->create($data['email'], password_hash($mdp, PASSWORD_DEFAULT), 'CITOYEN');
        Auth::login(['id_utilisateur' => $id]);
        Response::ok(['utilisateur' => Auth::user(), 'csrf' => Auth::csrfToken()], 201);
    }

    /**
     * POST auth/logout
     */
    public function logout(): void
    {
        Auth::logout();
        Response::ok(['message' => 'Deconnexion effectuee.']);
    }

    /**
     * DELETE auth/me : suppression du compte courant (droit a l'effacement RGPD).
     */
    public function deleteMe(): void
    {
        $user = Auth::requireRole('CITOYEN', 'AGENT', 'ADMIN');
        if ($this->model->aDesHistoriques($user['id_utilisateur'])) {
            throw new HttpException(
                'Suppression directe impossible : votre compte est lie au journal d audit. Contactez un administrateur.',
                409
            );
        }
        $this->model->delete($user['id_utilisateur']);
        Auth::logout();
        Response::ok(['message' => 'Compte et donnees personnelles supprimes.']);
    }

    /**
     * GET auth/communes : liste des communes surveillees par l'utilisateur connecte.
     */
    public function communes(): void
    {
        $user = Auth::requireRole('CITOYEN', 'AGENT', 'ADMIN');
        Response::ok(['communes' => $this->model->findCommunesSuivies($user['id_utilisateur'])]);
    }

    /**
     * POST auth/communes : { id_commune }
     */
    public function addCommune(): void
    {
        $user = Auth::requireRole('CITOYEN', 'AGENT', 'ADMIN');
        $data = (new Validator(Request::json()))
            ->int('id_commune', 1, PHP_INT_MAX)
            ->validated();

        $this->model->ajouterCommuneSuivie($user['id_utilisateur'], $data['id_commune']);
        Response::ok(['communes' => $this->model->findCommunesSuivies($user['id_utilisateur'])], 201);
    }

    /**
     * DELETE auth/communes&id=<id_commune>
     */
    public function removeCommune(): void
    {
        $user = Auth::requireRole('CITOYEN', 'AGENT', 'ADMIN');
        $idCommune = Request::queryId('id');
        if ($idCommune === null) {
            throw new HttpException('Parametre "id" de commune requis.', 400);
        }

        $this->model->retirerCommuneSuivie($user['id_utilisateur'], $idCommune);
        Response::ok(['communes' => $this->model->findCommunesSuivies($user['id_utilisateur'])]);
    }
}
