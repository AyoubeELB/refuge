<script>
  import CarteCentres from '../components/CarteCentres.svelte';

  // Donnees d'exemple pour le squelette initial (remplacees ensuite par /api/index.php?route=centres)
  const centresInitiaux = [
    {
      id_centre: 1,
      nom: 'Gymnase Municipal Sud',
      adresse: '12 avenue des Sports',
      commune: 'Montpellier',
      code_postal: '34000',
      latitude: 43.610769,
      longitude: 3.876716,
      capacite_max: 250,
      places_disponibles: 142,
      statut: 'OUVERT',
      acces_pmr: true,
      accueil_animaux: true,
      sanitaires: true,
      restauration: true,
      date_derniere_maj: '2026-12-05 14:30',
    },
    {
      id_centre: 2,
      nom: 'Salle Polyvalente Jean Moulin',
      adresse: '4 rue de la Republique',
      commune: 'Nimes',
      code_postal: '30000',
      latitude: 43.836699,
      longitude: 4.360054,
      capacite_max: 120,
      places_disponibles: 0,
      statut: 'COMPLET',
      acces_pmr: true,
      accueil_animaux: false,
      sanitaires: true,
      restauration: true,
      date_derniere_maj: '2026-12-05 14:15',
    },
    {
      id_centre: 3,
      nom: 'Ecole Primaire Les Garrigues',
      adresse: '8 chemin des Pins',
      commune: 'Aix-en-Provence',
      code_postal: '13100',
      latitude: 43.529742,
      longitude: 5.447427,
      capacite_max: 180,
      places_disponibles: 95,
      statut: 'OUVERT',
      acces_pmr: false,
      accueil_animaux: true,
      sanitaires: true,
      restauration: false,
      date_derniere_maj: '2026-12-05 14:40',
    },
  ];

  const alertesActives = [
    {
      id: 1,
      type: 'CONSIGNE_OFFICIELLE',
      titre: 'Vigilance incendie secteur Garrigues',
      message:
        'Evitez les zones boisees et suivez les consignes des secours. Plusieurs centres sont ouverts.',
      date: '2026-12-05 14:20',
    },
  ];

  let recherche = $state('');
  let filtrePmr = $state(false);
  let filtreAnimaux = $state(false);
  let filtreRestauration = $state(false);
  let uniquementOuverts = $state(false);
  let userPosition = $state(null);
  let geoMessage = $state('');

  let centresFiltres = $derived(
    centresInitiaux.filter((centre) => {
      if (filtrePmr && !centre.acces_pmr) return false;
      if (filtreAnimaux && !centre.accueil_animaux) return false;
      if (filtreRestauration && !centre.restauration) return false;
      if (uniquementOuverts && centre.statut !== 'OUVERT') return false;
      if (recherche.trim() !== '') {
        const q = recherche.trim().toLowerCase();
        const cible = `${centre.nom} ${centre.commune} ${centre.code_postal}`.toLowerCase();
        if (!cible.includes(q)) return false;
      }
      return true;
    })
  );

  function demanderGeolocalisation() {
    if (!navigator.geolocation) {
      geoMessage = 'La geolocalisation n est pas prise en charge par ce navigateur.';
      return;
    }
    geoMessage = 'Demande de position en cours...';
    navigator.geolocation.getCurrentPosition(
      (pos) => {
        userPosition = {
          lat: pos.coords.latitude,
          lng: pos.coords.longitude,
        };
        geoMessage = 'Position prise en compte uniquement pour cette session (non enregistree).';
      },
      () => {
        geoMessage = 'Acces GPS refuse. Utilisez la recherche par commune ou code postal.';
      }
    );
  }
</script>

<section class="alert-banner" aria-label="Alertes en cours">
  {#each alertesActives as alerte}
    <div class="alert-item">
      <span class="badge badge-alerte">{alerte.type}</span>
      <strong>{alerte.titre}</strong>
      <p>{alerte.message}</p>
      <small>Emise le {alerte.date}</small>
    </div>
  {/each}
</section>

<section class="grid-layout">
  <div class="card">
    <h1>Centres d'hebergement d'urgence</h1>
    <p class="subtitle">
      Recherchez un lieu sur par commune ou via votre position GPS (avec consentement explicite).
    </p>

    <div class="controls">
      <label class="sr-only" for="search-commune">Rechercher une commune ou un centre</label>
      <input
        id="search-commune"
        type="search"
        placeholder="Commune, code postal ou nom du centre..."
        bind:value={recherche}
      />
      <button type="button" class="btn" onclick={demanderGeolocalisation}>
        Me localiser (GPS)
      </button>
    </div>

    {#if geoMessage}
      <p class="geo-info" role="status">{geoMessage}</p>
    {/if}

    <div class="filters" role="group" aria-label="Filtres des centres">
      <label><input type="checkbox" bind:checked={uniquementOuverts} /> Ouverts uniquement</label>
      <label><input type="checkbox" bind:checked={filtrePmr} /> Acces PMR</label>
      <label><input type="checkbox" bind:checked={filtreAnimaux} /> Animaux acceptes</label>
      <label><input type="checkbox" bind:checked={filtreRestauration} /> Restauration</label>
    </div>

    <CarteCentres centres={centresFiltres} {userPosition} />
  </div>

  <div class="card">
    <h2>Centres disponibles ({centresFiltres.length})</h2>
    {#if centresFiltres.length === 0}
      <p>Aucun centre ne correspond aux criteres selectionnes.</p>
    {:else}
      <ul class="centre-list">
        {#each centresFiltres as centre}
          <li class="centre-item">
            <div class="centre-head">
              <strong>{centre.nom}</strong>
              <span
                class="badge"
                class:badge-ouvert={centre.statut === 'OUVERT'}
                class:badge-complet={centre.statut === 'COMPLET'}
                class:badge-ferme={centre.statut === 'FERME'}
              >
                {centre.statut}
              </span>
            </div>
            <p class="centre-addr">
              {centre.adresse}, {centre.code_postal} {centre.commune}
            </p>
            <p class="centre-meta">
              Places libres : <strong>{centre.places_disponibles}</strong> / {centre.capacite_max}
            </p>
            <p class="centre-services">
              {centre.acces_pmr ? 'PMR' : 'Sans PMR'} |
              {centre.accueil_animaux ? 'Animaux OK' : 'Sans animaux'} |
              {centre.restauration ? 'Restauration' : 'Sans restauration'}
            </p>
            <small class="centre-maj">Derniere mise a jour : {centre.date_derniere_maj}</small>
          </li>
        {/each}
      </ul>
    {/if}
  </div>
</section>

<style>
  .alert-banner {
    margin-bottom: 1.25rem;
  }

  .alert-item {
    background: var(--danger-bg);
    border: 1px solid #f5c2c0;
    border-left: 5px solid var(--accent);
    border-radius: var(--radius);
    padding: 0.9rem 1rem;
  }

  .alert-item p {
    margin: 0.4rem 0;
  }

  .grid-layout {
    display: grid;
    grid-template-columns: 1.4fr 1fr;
    gap: 1.25rem;
  }

  @media (max-width: 900px) {
    .grid-layout {
      grid-template-columns: 1fr;
    }
  }

  h1,
  h2 {
    margin-top: 0;
  }

  .subtitle {
    color: var(--text-muted);
    margin-top: -0.4rem;
  }

  .controls {
    display: flex;
    flex-wrap: wrap;
    gap: 0.6rem;
    margin-bottom: 0.75rem;
  }

  .controls input {
    flex: 1;
    min-width: 220px;
    padding: 0.55rem 0.75rem;
    border: 1px solid var(--border);
    border-radius: var(--radius);
    font-size: 0.95rem;
  }

  .geo-info {
    font-size: 0.88rem;
    color: var(--primary);
    margin: 0 0 0.75rem;
  }

  .filters {
    display: flex;
    flex-wrap: wrap;
    gap: 1rem;
    margin-bottom: 1rem;
    font-size: 0.9rem;
  }

  .centre-list {
    list-style: none;
    padding: 0;
    margin: 0;
    display: flex;
    flex-direction: column;
    gap: 0.85rem;
  }

  .centre-item {
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 0.85rem;
    background: var(--surface-alt);
  }

  .centre-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 0.5rem;
  }

  .centre-addr,
  .centre-meta,
  .centre-services {
    margin: 0.3rem 0;
    font-size: 0.9rem;
  }

  .centre-maj {
    color: var(--text-muted);
  }
</style>
