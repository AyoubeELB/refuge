<script>
  let { utilisateur = null, onAuthChange = () => {} } = $props();

  let mode = $state('connexion');
  let email = $state('');
  let motDePasse = $state('');
  let roleDemo = $state('AGENT');
  let consentementRgpd = $state(false);
  let erreur = $state('');
  let messageSucces = $state('');

  // Communes suivies par le citoyen connecte (table SURVEILLER_COMMUNE)
  let communesSuivies = $state([
    { code_insee: '34172', nom: 'Montpellier', code_postal: '34000' },
    { code_insee: '30189', nom: 'Nimes', code_postal: '30000' },
  ]);
  let nouvelleCommune = $state('');

  async function soumettreFormulaire(event) {
    event.preventDefault();
    erreur = '';
    messageSucces = '';

    if (!email.trim() || motDePasse.length < 6) {
      erreur = 'Veuillez saisir un email valide et un mot de passe de 6 caracteres minimum.';
      return;
    }

    if (mode === 'inscription' && !consentementRgpd) {
      erreur = 'Le consentement RGPD est obligatoire pour creer un compte.';
      return;
    }

    // Mode local en attendant le branchement complet de l'endpoint PHP d'authentification
    const profil = {
      email: email.trim().toLowerCase(),
      role: mode === 'inscription' ? 'CITOYEN' : roleDemo,
      date_creation: new Date().toISOString().slice(0, 10),
    };

    onAuthChange(profil);
    motDePasse = '';
    messageSucces =
      mode === 'inscription'
        ? 'Compte citoyen cree avec succes.'
        : 'Connexion reussie.';
  }

  function ajouterCommune(event) {
    event.preventDefault();
    const valeur = nouvelleCommune.trim();
    if (!valeur) return;
    communesSuivies = [
      ...communesSuivies,
      { code_insee: '00000', nom: valeur, code_postal: '-----' },
    ];
    nouvelleCommune = '';
  }

  function retirerCommune(index) {
    communesSuivies = communesSuivies.filter((_, i) => i !== index);
  }

  function supprimerCompte() {
    onAuthChange(null);
    communesSuivies = [];
    messageSucces = 'Vos donnees de session ont ete supprimees (droit a l effacement RGPD).';
  }
</script>

<section class="auth-layout">
  {#if !utilisateur}
    <div class="card auth-card">
      <div class="tabs" role="tablist">
        <button
          type="button"
          class="tab-btn"
          class:active={mode === 'connexion'}
          onclick={() => {
            mode = 'connexion';
            erreur = '';
          }}
        >
          Connexion
        </button>
        <button
          type="button"
          class="tab-btn"
          class:active={mode === 'inscription'}
          onclick={() => {
            mode = 'inscription';
            erreur = '';
          }}
        >
          Inscription citoyen
        </button>
      </div>

      <h1>{mode === 'connexion' ? 'Connexion a votre espace' : 'Creer un compte citoyen'}</h1>
      <p class="muted">
        L'acces aux centres d'hebergement reste libre sans compte. La connexion permet aux citoyens
        de suivre des communes et aux agents de gerer les crises.
      </p>

      <form class="auth-form" onsubmit={soumettreFormulaire}>
        <label for="auth-email">Adresse e-mail</label>
        <input
          id="auth-email"
          type="email"
          required
          autocomplete="email"
          placeholder="prenom.nom@exemple.fr"
          bind:value={email}
        />

        <label for="auth-pwd">Mot de passe</label>
        <input
          id="auth-pwd"
          type="password"
          required
          minlength="6"
          autocomplete={mode === 'connexion' ? 'current-password' : 'new-password'}
          placeholder="Minimum 6 caracteres"
          bind:value={motDePasse}
        />

        {#if mode === 'connexion'}
          <label for="auth-role">Role de test local</label>
          <select id="auth-role" bind:value={roleDemo}>
            <option value="CITOYEN">Citoyen enregistre</option>
            <option value="AGENT">Agent operationnel</option>
            <option value="ADMIN">Administrateur systeme</option>
          </select>
        {:else}
          <label class="checkbox-row">
            <input type="checkbox" bind:checked={consentementRgpd} />
            <span>
              J'accepte la collecte minimale de mon adresse e-mail uniquement pour la gestion de
              mon compte et mes communes surveillees (RGPD).
            </span>
          </label>
        {/if}

        {#if erreur}
          <p class="msg-error" role="alert">{erreur}</p>
        {/if}
        {#if messageSucces}
          <p class="msg-ok" role="status">{messageSucces}</p>
        {/if}

        <button type="submit" class="btn">
          {mode === 'connexion' ? 'Se connecter' : 'Creer mon compte'}
        </button>
      </form>
    </div>
  {:else}
    <div class="card">
      <div class="profile-head">
        <div>
          <h1>Mon profil</h1>
          <p class="muted">
            Connecte en tant que <strong>{utilisateur.email}</strong>
            (<span class="badge badge-ouvert">{utilisateur.role}</span>)
          </p>
        </div>
        <button type="button" class="btn btn-secondary" onclick={() => onAuthChange(null)}>
          Se deconnecter
        </button>
      </div>

      <h2>Mes communes surveillees</h2>
      <form class="commune-form" onsubmit={ajouterCommune}>
        <label class="sr-only" for="add-commune">Ajouter une commune a surveiller</label>
        <input
          id="add-commune"
          type="text"
          placeholder="Nom d'une commune (ex: Aix-en-Provence)"
          bind:value={nouvelleCommune}
        />
        <button type="submit" class="btn">Ajouter</button>
      </form>

      {#if communesSuivies.length === 0}
        <p class="muted">Aucune commune surveillee pour le moment.</p>
      {:else}
        <ul class="commune-list">
          {#each communesSuivies as commune, index}
            <li>
              <span>
                <strong>{commune.nom}</strong> ({commune.code_postal})
              </span>
              <button
                type="button"
                class="btn btn-secondary btn-sm"
                onclick={() => retirerCommune(index)}
              >
                Retirer
              </button>
            </li>
          {/each}
        </ul>
      {/if}

      <div class="rgpd-box">
        <h3>Donnees personnelles (RGPD)</h3>
        <p class="muted">
          Seuls votre adresse e-mail et votre mot de passe chiffre sont conserves. Vous pouvez
          supprimer votre compte a tout moment.
        </p>
        <button type="button" class="btn btn-danger" onclick={supprimerCompte}>
          Supprimer mes donnees et mon compte
        </button>
      </div>
    </div>
  {/if}
</section>

<style>
  .auth-layout {
    max-width: 680px;
    margin: 0 auto;
  }

  .tabs {
    display: flex;
    gap: 0.5rem;
    margin-bottom: 1rem;
  }

  .tab-btn {
    flex: 1;
    padding: 0.55rem 0.9rem;
    border: 1px solid var(--border);
    border-radius: var(--radius);
    background: var(--surface-alt);
    color: var(--text);
    font-weight: 600;
    cursor: pointer;
  }

  .tab-btn.active {
    background: var(--primary);
    color: #ffffff;
    border-color: var(--primary);
  }

  h1,
  h2,
  h3 {
    margin-top: 0;
  }

  .muted {
    color: var(--text-muted);
  }

  .auth-form {
    display: flex;
    flex-direction: column;
    gap: 0.7rem;
  }

  .auth-form input,
  .auth-form select,
  .commune-form input {
    padding: 0.55rem 0.75rem;
    border: 1px solid var(--border);
    border-radius: var(--radius);
    font-size: 0.95rem;
  }

  .checkbox-row {
    display: flex;
    align-items: flex-start;
    gap: 0.5rem;
    font-size: 0.88rem;
  }

  .msg-error {
    margin: 0;
    padding: 0.55rem 0.75rem;
    border-radius: var(--radius);
    background: var(--danger-bg);
    color: var(--danger-text);
  }

  .msg-ok {
    margin: 0;
    padding: 0.55rem 0.75rem;
    border-radius: var(--radius);
    background: var(--ok-bg);
    color: var(--ok-text);
  }

  .profile-head {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
    gap: 1rem;
    margin-bottom: 1.25rem;
  }

  .commune-form {
    display: flex;
    gap: 0.5rem;
    margin-bottom: 0.9rem;
  }

  .commune-form input {
    flex: 1;
  }

  .commune-list {
    list-style: none;
    padding: 0;
    margin: 0 0 1.5rem;
    display: flex;
    flex-direction: column;
    gap: 0.55rem;
  }

  .commune-list li {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.65rem 0.85rem;
    background: var(--surface-alt);
    border: 1px solid var(--border);
    border-radius: var(--radius);
  }

  .btn-sm {
    padding: 0.35rem 0.65rem;
    font-size: 0.85rem;
  }

  .rgpd-box {
    border-top: 1px solid var(--border);
    padding-top: 1rem;
  }

  .btn-danger {
    background: var(--accent);
    border-color: var(--accent);
  }

  .btn-danger:hover {
    background: #8f241b;
  }
</style>
