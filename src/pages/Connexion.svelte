<script>
  import { onMount } from 'svelte';
  import { apiRequest, setCsrfToken } from '../lib/apiClient.js';

  let { utilisateur = null, onAuthChange = () => {} } = $props();

  let mode = $state('connexion');
  let email = $state('');
  let motDePasse = $state('');
  let roleDemo = $state('AGENT');
  let consentementRgpd = $state(false);
  let erreur = $state('');
  let messageSucces = $state('');
  let enCours = $state(false);
  let modeLocal = $state(false);

  // Communes suivies par l'utilisateur connecte (table SURVEILLER_COMMUNE)
  let communesSuivies = $state([
    { id_commune: 1, code_insee: '34172', nom: 'Montpellier', code_postal: '34000' },
    { id_commune: 4, code_insee: '30189', nom: 'Nimes', code_postal: '30000' },
  ]);
  let communesDisponibles = $state([]);
  let communeSelectionnee = $state('');
  let nouvelleCommuneLibre = $state('');

  async function chargerDonneesUtilisateur() {
    try {
      const me = await apiRequest('auth/me');
      modeLocal = false;
      if (me.utilisateur) {
        onAuthChange(me.utilisateur);
        const [suiviesRes, communesRes] = await Promise.allSettled([
          apiRequest('auth/communes'),
          apiRequest('communes'),
        ]);
        if (suiviesRes.status === 'fulfilled' && Array.isArray(suiviesRes.value.communes)) {
          communesSuivies = suiviesRes.value.communes;
        }
        if (communesRes.status === 'fulfilled' && Array.isArray(communesRes.value.communes)) {
          communesDisponibles = communesRes.value.communes;
        }
      }
    } catch {
      modeLocal = true;
    }
  }

  onMount(chargerDonneesUtilisateur);

  function motDePasseValideInscription(mdp) {
    return mdp.length >= 10 && /[A-Za-z]/.test(mdp) && /\d/.test(mdp);
  }

  async function soumettreFormulaire(event) {
    event.preventDefault();
    erreur = '';
    messageSucces = '';

    if (!email.trim()) {
      erreur = 'Veuillez saisir une adresse e-mail valide.';
      return;
    }

    if (mode === 'inscription') {
      if (!motDePasseValideInscription(motDePasse)) {
        erreur =
          'Le mot de passe doit contenir au moins 10 caracteres, avec au moins une lettre et un chiffre.';
        return;
      }
      if (!consentementRgpd) {
        erreur = 'Le consentement RGPD est obligatoire pour creer un compte.';
        return;
      }
    } else if (motDePasse.length < 6) {
      erreur = 'Veuillez saisir votre mot de passe.';
      return;
    }

    enCours = true;
    try {
      const endpoint = mode === 'inscription' ? 'auth/register' : 'auth/login';
      const payload = await apiRequest(endpoint, {
        method: 'POST',
        body: {
          email: email.trim().toLowerCase(),
          mot_de_passe: motDePasse,
        },
      });
      modeLocal = false;
      onAuthChange(payload.utilisateur);
      motDePasse = '';
      messageSucces =
        mode === 'inscription' ? 'Compte citoyen cree avec succes.' : 'Connexion reussie.';
      await chargerDonneesUtilisateur();
    } catch (err) {
      if (err.network) {
        // Repli local uniquement si l'API PHP n'est pas disponible sur le poste
        modeLocal = true;
        onAuthChange({
          email: email.trim().toLowerCase(),
          role: mode === 'inscription' ? 'CITOYEN' : roleDemo,
          date_creation: new Date().toISOString().slice(0, 10),
        });
        motDePasse = '';
        messageSucces = 'Session locale ouverte (API PHP non detectee).';
      } else {
        erreur = err.message || 'Identifiants invalides.';
      }
    } finally {
      enCours = false;
    }
  }

  async function seDeconnecter() {
    erreur = '';
    messageSucces = '';
    try {
      if (!modeLocal) {
        await apiRequest('auth/logout', { method: 'POST' });
      }
    } catch {
      // On vide quand meme la session cote client
    }
    setCsrfToken('');
    onAuthChange(null);
  }

  async function ajouterCommune(event) {
    event.preventDefault();
    erreur = '';

    if (!modeLocal && communeSelectionnee) {
      try {
        const res = await apiRequest('auth/communes', {
          method: 'POST',
          body: { id_commune: Number(communeSelectionnee) },
        });
        communesSuivies = res.communes || communesSuivies;
        communeSelectionnee = '';
        return;
      } catch (err) {
        erreur = err.message || 'Impossible d ajouter cette commune.';
        return;
      }
    }

    const valeur = nouvelleCommuneLibre.trim();
    if (!valeur) return;
    communesSuivies = [
      ...communesSuivies,
      { id_commune: Date.now(), code_insee: '00000', nom: valeur, code_postal: '-----' },
    ];
    nouvelleCommuneLibre = '';
  }

  async function retirerCommune(commune, index) {
    if (!modeLocal && commune.id_commune) {
      try {
        const res = await apiRequest('auth/communes', {
          method: 'DELETE',
          params: { id: commune.id_commune },
        });
        communesSuivies = res.communes || [];
        return;
      } catch (err) {
        erreur = err.message || 'Impossible de retirer cette commune.';
        return;
      }
    }
    communesSuivies = communesSuivies.filter((_, i) => i !== index);
  }

  async function supprimerCompte() {
    erreur = '';
    try {
      if (!modeLocal) {
        await apiRequest('auth/me', { method: 'DELETE' });
      }
      setCsrfToken('');
      onAuthChange(null);
      communesSuivies = [];
      messageSucces = 'Votre compte et vos donnees personnelles ont ete supprimes (RGPD).';
    } catch (err) {
      erreur = err.message || 'Suppression du compte impossible.';
    }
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
          minlength={mode === 'inscription' ? 10 : 6}
          autocomplete={mode === 'connexion' ? 'current-password' : 'new-password'}
          placeholder={mode === 'inscription'
            ? '10 caracteres min (lettre + chiffre)'
            : 'Votre mot de passe'}
          bind:value={motDePasse}
        />

        {#if mode === 'connexion' && modeLocal}
          <label for="auth-role">Role de secours (mode hors ligne sans PHP)</label>
          <select id="auth-role" bind:value={roleDemo}>
            <option value="CITOYEN">Citoyen enregistre</option>
            <option value="AGENT">Agent operationnel</option>
            <option value="ADMIN">Administrateur systeme</option>
          </select>
        {/if}

        {#if mode === 'inscription'}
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

        <button type="submit" class="btn" disabled={enCours}>
          {enCours
            ? 'Verification...'
            : mode === 'connexion'
              ? 'Se connecter'
              : 'Creer mon compte'}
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
        <button type="button" class="btn btn-secondary" onclick={seDeconnecter}>
          Se deconnecter
        </button>
      </div>

      {#if erreur}
        <p class="msg-error" role="alert">{erreur}</p>
      {/if}
      {#if messageSucces}
        <p class="msg-ok" role="status">{messageSucces}</p>
      {/if}

      <h2>Mes communes surveillees</h2>
      <form class="commune-form" onsubmit={ajouterCommune}>
        {#if !modeLocal && communesDisponibles.length > 0}
          <label class="sr-only" for="select-commune">Choisir une commune</label>
          <select id="select-commune" bind:value={communeSelectionnee} required>
            <option value="">Choisir une commune...</option>
            {#each communesDisponibles as c}
              <option value={c.id_commune}>{c.nom} ({c.code_postal})</option>
            {/each}
          </select>
        {:else}
          <label class="sr-only" for="add-commune">Ajouter une commune a surveiller</label>
          <input
            id="add-commune"
            type="text"
            placeholder="Nom d'une commune (ex: Aix-en-Provence)"
            bind:value={nouvelleCommuneLibre}
          />
        {/if}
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
                onclick={() => retirerCommune(commune, index)}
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
  .commune-form input,
  .commune-form select {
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
    margin: 0 0 0.75rem;
    padding: 0.55rem 0.75rem;
    border-radius: var(--radius);
    background: var(--danger-bg);
    color: var(--danger-text);
  }

  .msg-ok {
    margin: 0 0 0.75rem;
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

  .commune-form input,
  .commune-form select {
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
