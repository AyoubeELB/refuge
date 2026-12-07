<script>
  import { onMount } from 'svelte';
  import { apiRequest } from '../lib/apiClient.js';

  let { utilisateur = null } = $props();

  let centres = $state([
    {
      id_centre: 1,
      nom: 'Gymnase Municipal Sud',
      commune: 'Montpellier',
      adresse: '12 avenue des Sports',
      capacite_max: 250,
      places_disponibles: 142,
      statut: 'OUVERT',
      acces_pmr: true,
      accueil_animaux: true,
      sanitaires: true,
      restauration: true,
      date_derniere_maj: '2026-12-06 14:10',
    },
    {
      id_centre: 2,
      nom: 'Salle Polyvalente Jean Moulin',
      commune: 'Nimes',
      adresse: '4 rue de la Republique',
      capacite_max: 120,
      places_disponibles: 0,
      statut: 'COMPLET',
      acces_pmr: true,
      accueil_animaux: false,
      sanitaires: true,
      restauration: true,
      date_derniere_maj: '2026-12-06 13:50',
    },
  ]);

  let communes = $state([]);
  let nouveauNom = $state('');
  let nouvelleCommune = $state('');
  let idCommuneSelectionnee = $state('');
  let nouvelleAdresse = $state('');
  let nouvelleLatitude = $state('43.610769');
  let nouvelleLongitude = $state('3.876716');
  let nouvelleCapacite = $state(100);
  let feedback = $state('');
  let erreur = $state('');
  let apiConnectee = $state(false);

  let incidents = $state([
    {
      id_incident: 1,
      reference: 'INC-2026-001',
      type_incident: 'Incendie de foret',
      gravite: 'ELEVE',
      statut: 'EN_COURS',
      description: 'Depart de feu actif au nord du massif des Garrigues.',
    },
  ]);
  let incType = $state('Incendie de foret');
  let incGravite = $state('ELEVE');
  let incDescription = $state('');

  let alertes = $state([
    {
      id_alerte: 1,
      titre: 'Vigilance incendie secteur Garrigues',
      type_alerte: 'CONSIGNE_OFFICIELLE',
      nom_zone: 'Montpellier / Garrigues',
      message: 'Evitez les zones boisees et suivez les consignes des secours.',
      date_emission: '2026-12-06 14:00',
    },
  ]);
  let alerteTitre = $state('');
  let alerteType = $state('ALERTE');
  let alerteCible = $state('');
  let alerteMessage = $state('');

  let autorise = $derived(
    utilisateur && (utilisateur.role === 'AGENT' || utilisateur.role === 'ADMIN')
  );

  let nbOuverts = $derived(centres.filter((c) => c.statut === 'OUVERT').length);
  let totalPlacesLibres = $derived(
    centres.reduce((acc, c) => acc + (c.statut === 'OUVERT' ? Number(c.places_disponibles) : 0), 0)
  );

  function horodatageActuel() {
    const d = new Date();
    return `${d.toISOString().slice(0, 10)} ${d.toTimeString().slice(0, 5)}`;
  }

  function normaliserCentre(c) {
    return {
      ...c,
      id_centre: Number(c.id_centre),
      capacite_max: Number(c.capacite_max),
      places_disponibles: Number(c.places_disponibles),
      acces_pmr: Boolean(Number(c.acces_pmr)),
      accueil_animaux: Boolean(Number(c.accueil_animaux)),
      sanitaires: Boolean(Number(c.sanitaires)),
      restauration: Boolean(Number(c.restauration)),
    };
  }

  async function chargerDonnees() {
    const [centresRes, incidentsRes, alertesRes, communesRes] = await Promise.allSettled([
      apiRequest('centres'),
      apiRequest('incidents'),
      apiRequest('alertes'),
      apiRequest('communes'),
    ]);

    let okCount = 0;
    if (centresRes.status === 'fulfilled' && Array.isArray(centresRes.value.centres)) {
      centres = centresRes.value.centres.map(normaliserCentre);
      okCount++;
    }
    if (incidentsRes.status === 'fulfilled' && Array.isArray(incidentsRes.value.incidents)) {
      incidents = incidentsRes.value.incidents;
      okCount++;
    }
    if (alertesRes.status === 'fulfilled' && Array.isArray(alertesRes.value.alertes)) {
      alertes = alertesRes.value.alertes;
      okCount++;
    }
    if (communesRes.status === 'fulfilled' && Array.isArray(communesRes.value.communes)) {
      communes = communesRes.value.communes;
    }
    apiConnectee = okCount > 0;
  }

  onMount(chargerDonnees);

  async function majCentreServeur(idCentre, patch, messageOk) {
    erreur = '';
    feedback = '';
    try {
      const res = await apiRequest('centres', {
        method: 'PUT',
        params: { id: idCentre },
        body: patch,
      });
      if (res.centre) {
        const maj = normaliserCentre(res.centre);
        centres = centres.map((c) => (c.id_centre === idCentre ? maj : c));
      }
      feedback = messageOk;
    } catch (err) {
      if (err.network) {
        centres = centres.map((c) =>
          c.id_centre === idCentre ? { ...c, ...patch, date_derniere_maj: horodatageActuel() } : c
        );
        feedback = `${messageOk} (mode local)`;
      } else {
        erreur = err.message || 'Echec de mise a jour du centre.';
      }
    }
  }

  function majStatut(idCentre, nouveauStatut) {
    const cible = centres.find((c) => c.id_centre === idCentre);
    if (!cible) return;
    const patch = { statut: nouveauStatut };
    if (nouveauStatut === 'COMPLET' || nouveauStatut === 'FERME') {
      patch.places_disponibles = 0;
    }
    majCentreServeur(idCentre, patch, `Statut mis a jour (${nouveauStatut}).`);
  }

  function majPlaces(idCentre, valeur) {
    const n = Number(valeur);
    const cible = centres.find((c) => c.id_centre === idCentre);
    if (!cible || Number.isNaN(n)) return;
    const clamped = Math.max(0, Math.min(cible.capacite_max, n));
    const patch = { places_disponibles: clamped };
    if (clamped === 0 && cible.statut === 'OUVERT') {
      patch.statut = 'COMPLET';
    }
    majCentreServeur(idCentre, patch, 'Places disponibles actualisees.');
  }

  function toggleService(idCentre, cle) {
    const cible = centres.find((c) => c.id_centre === idCentre);
    if (!cible) return;
    majCentreServeur(idCentre, { [cle]: !cible[cle] }, 'Services du centre mis a jour.');
  }

  async function creerCentre(event) {
    event.preventDefault();
    erreur = '';
    feedback = '';

    const capacite = Number(nouvelleCapacite);
    if (!nouveauNom.trim() || capacite <= 0) return;

    const payload = {
      nom: nouveauNom.trim(),
      adresse: nouvelleAdresse.trim() || 'Adresse a completer',
      latitude: Number(nouvelleLatitude) || 43.610769,
      longitude: Number(nouvelleLongitude) || 3.876716,
      capacite_max: capacite,
      places_disponibles: capacite,
      statut: 'OUVERT',
      id_commune: Number(idCommuneSelectionnee) || 1,
      acces_pmr: true,
      accueil_animaux: false,
      sanitaires: true,
      restauration: false,
    };

    try {
      const res = await apiRequest('centres', { method: 'POST', body: payload });
      if (res.centre) {
        centres = [normaliserCentre(res.centre), ...centres];
      }
      feedback = `Centre "${payload.nom}" enregistre.`;
    } catch (err) {
      if (err.network) {
        centres = [
          {
            ...payload,
            id_centre: Date.now(),
            commune: nouvelleCommune.trim() || 'Montpellier',
            date_derniere_maj: horodatageActuel(),
          },
          ...centres,
        ];
        feedback = `Centre "${payload.nom}" enregistre (mode local).`;
      } else {
        erreur = err.message || 'Impossible de creer le centre.';
        return;
      }
    }

    nouveauNom = '';
    nouvelleCommune = '';
    nouvelleAdresse = '';
    nouvelleCapacite = 100;
  }

  async function declarerIncident(event) {
    event.preventDefault();
    erreur = '';
    feedback = '';
    if (!incType.trim()) return;

    const ref = `INC-${new Date().getFullYear()}-${String(incidents.length + 1).padStart(3, '0')}`;
    const body = {
      reference: ref,
      type_incident: incType.trim(),
      gravite: incGravite,
      statut: 'EN_COURS',
      description: incDescription.trim() || 'Aucune precision complementaire.',
    };

    try {
      const res = await apiRequest('incidents', { method: 'POST', body });
      if (res.incident) {
        incidents = [res.incident, ...incidents];
      }
      feedback = `Incident ${ref} declare.`;
    } catch (err) {
      if (err.network) {
        incidents = [{ id_incident: Date.now(), ...body }, ...incidents];
        feedback = `Incident ${ref} declare (mode local).`;
      } else {
        erreur = err.message || 'Impossible de declarer l incident.';
        return;
      }
    }
    incDescription = '';
  }

  async function majStatutIncident(idIncident, statut) {
    erreur = '';
    feedback = '';
    try {
      const res = await apiRequest('incidents', {
        method: 'PUT',
        params: { id: idIncident },
        body: { statut },
      });
      if (res.incident) {
        incidents = incidents.map((inc) => (inc.id_incident === idIncident ? res.incident : inc));
      }
      feedback = `Statut d'incident passe a ${statut}.`;
    } catch (err) {
      if (err.network) {
        incidents = incidents.map((inc) =>
          inc.id_incident === idIncident ? { ...inc, statut } : inc
        );
        feedback = `Statut d'incident passe a ${statut} (mode local).`;
      } else {
        erreur = err.message || 'Impossible de mettre a jour l incident.';
      }
    }
  }

  async function publierAlerte(event) {
    event.preventDefault();
    erreur = '';
    feedback = '';
    if (!alerteTitre.trim() || !alerteMessage.trim()) return;

    const body = {
      titre: alerteTitre.trim(),
      type_alerte: alerteType,
      message: alerteMessage.trim(),
    };

    try {
      const res = await apiRequest('alertes', { method: 'POST', body });
      if (res.alerte) {
        alertes = [res.alerte, ...alertes];
      }
      feedback = 'Alerte diffusee aux citoyens.';
    } catch (err) {
      if (err.network) {
        alertes = [
          {
            id_alerte: Date.now(),
            ...body,
            nom_zone: alerteCible.trim() || 'Zone generale',
            date_emission: horodatageActuel(),
          },
          ...alertes,
        ];
        feedback = 'Alerte diffusee (mode local).';
      } else {
        erreur = err.message || 'Impossible de publier l alerte.';
        return;
      }
    }

    alerteTitre = '';
    alerteCible = '';
    alerteMessage = '';
  }
</script>

{#if !autorise}
  <section class="card">
    <h1>Espace Agent Operationnel</h1>
    <p class="muted">
      Acces reserve aux agents habilites et administrateurs. Connectez-vous depuis la page
      Connexion avec un compte AGENT ou ADMIN.
    </p>
  </section>
{:else}
  <section class="agent-page">
    <div class="card">
      <h1>Tableau de bord operationnel</h1>
      <p class="muted">
        Agent connecte : <strong>{utilisateur.email}</strong>
        ({apiConnectee ? 'connecte a l API PHP' : 'mode local'})
      </p>

      <div class="kpi-grid">
        <div class="kpi">
          <span class="kpi-val">{centres.length}</span>
          <span>Centres suivis</span>
        </div>
        <div class="kpi">
          <span class="kpi-val">{nbOuverts}</span>
          <span>Centres ouverts</span>
        </div>
        <div class="kpi">
          <span class="kpi-val">{totalPlacesLibres}</span>
          <span>Places libres cumulees</span>
        </div>
      </div>

      {#if erreur}
        <p class="err-box" role="alert">{erreur}</p>
      {/if}
      {#if feedback}
        <p class="feedback" role="status">{feedback}</p>
      {/if}
    </div>

    <div class="card">
      <h2>Gestion des centres d'hebergement</h2>
      <div class="centres-grid">
        {#each centres as centre}
          <article class="centre-card">
            <div class="row-between">
              <div>
                <strong>{centre.nom}</strong>
                <div class="muted">{centre.adresse}, {centre.commune}</div>
              </div>
              <span
                class="badge"
                class:badge-ouvert={centre.statut === 'OUVERT'}
                class:badge-complet={centre.statut === 'COMPLET'}
                class:badge-ferme={centre.statut === 'FERME'}
              >
                {centre.statut}
              </span>
            </div>

            <div class="actions-row">
              <button
                type="button"
                class="btn btn-sm"
                onclick={() => majStatut(centre.id_centre, 'OUVERT')}
              >
                Ouvrir
              </button>
              <button
                type="button"
                class="btn btn-secondary btn-sm"
                onclick={() => majStatut(centre.id_centre, 'COMPLET')}
              >
                Complet
              </button>
              <button
                type="button"
                class="btn btn-secondary btn-sm"
                onclick={() => majStatut(centre.id_centre, 'FERME')}
              >
                Fermer
              </button>
            </div>

            <div class="places-row">
              <label for={`places-${centre.id_centre}`}>
                Places libres (max {centre.capacite_max}) :
              </label>
              <input
                id={`places-${centre.id_centre}`}
                type="number"
                min="0"
                max={centre.capacite_max}
                value={centre.places_disponibles}
                onchange={(e) => majPlaces(centre.id_centre, e.currentTarget.value)}
              />
            </div>

            <div class="services-row">
              <label>
                <input
                  type="checkbox"
                  checked={centre.acces_pmr}
                  onchange={() => toggleService(centre.id_centre, 'acces_pmr')}
                />
                PMR
              </label>
              <label>
                <input
                  type="checkbox"
                  checked={centre.accueil_animaux}
                  onchange={() => toggleService(centre.id_centre, 'accueil_animaux')}
                />
                Animaux
              </label>
              <label>
                <input
                  type="checkbox"
                  checked={centre.sanitaires}
                  onchange={() => toggleService(centre.id_centre, 'sanitaires')}
                />
                Sanitaires
              </label>
              <label>
                <input
                  type="checkbox"
                  checked={centre.restauration}
                  onchange={() => toggleService(centre.id_centre, 'restauration')}
                />
                Restauration
              </label>
            </div>

            <small class="muted">Derniere MAJ : {centre.date_derniere_maj}</small>
          </article>
        {/each}
      </div>

      <h3>Enregistrer un nouveau centre</h3>
      <form class="create-form" onsubmit={creerCentre}>
        <input type="text" required placeholder="Nom du centre" bind:value={nouveauNom} />
        {#if communes.length > 0}
          <select bind:value={idCommuneSelectionnee} required aria-label="Commune">
            <option value="">Commune...</option>
            {#each communes as c}
              <option value={c.id_commune}>{c.nom} ({c.code_postal})</option>
            {/each}
          </select>
        {:else}
          <input type="text" required placeholder="Commune" bind:value={nouvelleCommune} />
        {/if}
        <input type="text" placeholder="Adresse postale" bind:value={nouvelleAdresse} />
        <input type="text" placeholder="Latitude (ex: 43.61)" bind:value={nouvelleLatitude} />
        <input type="text" placeholder="Longitude (ex: 3.88)" bind:value={nouvelleLongitude} />
        <input
          type="number"
          min="1"
          required
          placeholder="Capacite max"
          bind:value={nouvelleCapacite}
        />
        <button type="submit" class="btn">Creer le centre</button>
      </form>
    </div>

    <div class="two-col">
      <div class="card">
        <h2>Gestion des incidents</h2>
        <form class="stack-form" onsubmit={declarerIncident}>
          <input type="text" required placeholder="Type d'incident" bind:value={incType} />
          <select bind:value={incGravite} aria-label="Gravite de l'incident">
            <option value="FAIBLE">FAIBLE</option>
            <option value="MOYEN">MOYEN</option>
            <option value="ELEVE">ELEVE</option>
            <option value="CRITIQUE">CRITIQUE</option>
          </select>
          <textarea rows="2" placeholder="Description et contexte" bind:value={incDescription}></textarea>
          <button type="submit" class="btn">Declarer l'incident</button>
        </form>

        <ul class="item-list">
          {#each incidents as inc}
            <li>
              <div class="row-between">
                <strong>{inc.reference} - {inc.type_incident}</strong>
                <span class="badge badge-alerte">{inc.gravite}</span>
              </div>
              <p class="muted">{inc.description}</p>
              <div class="actions-row">
                <span class="badge badge-complet">{inc.statut}</span>
                <button
                  type="button"
                  class="btn btn-secondary btn-sm"
                  onclick={() => majStatutIncident(inc.id_incident, 'MAITRISE')}
                >
                  Maitrise
                </button>
                <button
                  type="button"
                  class="btn btn-secondary btn-sm"
                  onclick={() => majStatutIncident(inc.id_incident, 'CLOS')}
                >
                  Cloturer
                </button>
              </div>
            </li>
          {/each}
        </ul>
      </div>

      <div class="card">
        <h2>Diffusion d'alertes</h2>
        <form class="stack-form" onsubmit={publierAlerte}>
          <input type="text" required placeholder="Titre de l'alerte" bind:value={alerteTitre} />
          <select bind:value={alerteType} aria-label="Niveau d'alerte">
            <option value="INFORMATION">INFORMATION</option>
            <option value="RECOMMANDATION">RECOMMANDATION</option>
            <option value="ALERTE">ALERTE</option>
            <option value="CONSIGNE_OFFICIELLE">CONSIGNE_OFFICIELLE</option>
          </select>
          <input type="text" placeholder="Commune ou zone ciblee" bind:value={alerteCible} />
          <textarea rows="2" required placeholder="Message et consignes de securite" bind:value={alerteMessage}></textarea>
          <button type="submit" class="btn">Diffuser l'alerte</button>
        </form>

        <ul class="item-list">
          {#each alertes as alerte}
            <li>
              <div class="row-between">
                <strong>{alerte.titre}</strong>
                <span class="badge badge-alerte">{alerte.type_alerte}</span>
              </div>
              <p>{alerte.message}</p>
              <small class="muted">{alerte.nom_zone || 'General'} | {alerte.date_emission}</small>
            </li>
          {/each}
        </ul>
      </div>
    </div>
  </section>
{/if}

<style>
  .agent-page {
    display: flex;
    flex-direction: column;
    gap: 1.25rem;
  }

  h1,
  h2,
  h3 {
    margin-top: 0;
  }

  .muted {
    color: var(--text-muted);
    font-size: 0.9rem;
  }

  .kpi-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 0.85rem;
    margin-top: 1rem;
  }

  .kpi {
    background: var(--surface-alt);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 0.9rem;
    display: flex;
    flex-direction: column;
  }

  .kpi-val {
    font-size: 1.6rem;
    font-weight: 700;
    color: var(--primary);
  }

  .feedback {
    margin: 0.9rem 0 0;
    padding: 0.5rem 0.8rem;
    background: var(--ok-bg);
    color: var(--ok-text);
    border-radius: var(--radius);
  }

  .err-box {
    margin: 0.9rem 0 0;
    padding: 0.5rem 0.8rem;
    background: var(--danger-bg);
    color: var(--danger-text);
    border-radius: var(--radius);
  }

  .centres-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(310px, 1fr));
    gap: 1rem;
    margin-bottom: 1.5rem;
  }

  .centre-card {
    background: var(--surface-alt);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 1rem;
    display: flex;
    flex-direction: column;
    gap: 0.7rem;
  }

  .row-between {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 0.5rem;
  }

  .actions-row,
  .places-row,
  .services-row {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.55rem;
  }

  .btn-sm {
    padding: 0.35rem 0.65rem;
    font-size: 0.85rem;
  }

  .places-row input,
  .create-form input,
  .create-form select {
    padding: 0.45rem 0.65rem;
    border: 1px solid var(--border);
    border-radius: var(--radius);
  }

  .places-row input {
    width: 90px;
  }

  .create-form {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
    gap: 0.65rem;
  }

  .two-col {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1.25rem;
  }

  .stack-form {
    display: flex;
    flex-direction: column;
    gap: 0.6rem;
    margin-bottom: 1rem;
  }

  .stack-form input,
  .stack-form select,
  .stack-form textarea {
    padding: 0.5rem 0.7rem;
    border: 1px solid var(--border);
    border-radius: var(--radius);
    font-family: inherit;
  }

  .item-list {
    list-style: none;
    padding: 0;
    margin: 0;
    display: flex;
    flex-direction: column;
    gap: 0.7rem;
  }

  .item-list li {
    background: var(--surface-alt);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 0.75rem;
  }

  .item-list p {
    margin: 0.35rem 0;
  }

  @media (max-width: 750px) {
    .kpi-grid,
    .two-col {
      grid-template-columns: 1fr;
    }
  }
</style>
