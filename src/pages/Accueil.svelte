<script>
  import { onMount } from 'svelte';
  import CarteCentres from '../components/CarteCentres.svelte';
  import FicheCentre from '../components/FicheCentre.svelte';

  const basePath = (import.meta.env.BASE_URL || '/').replace(/\/$/, '');

  // Donnees de repli utilisees uniquement si l'API PHP locale est indisponible
  const centresFallback = [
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
      date_derniere_maj: '2026-12-06 13:30:00',
    },
    {
      id_centre: 2,
      nom: 'Complexe Sportif de la Mosson',
      adresse: '45 rue de l Europe',
      commune: 'Montpellier',
      code_postal: '34080',
      latitude: 43.6219,
      longitude: 3.8124,
      capacite_max: 200,
      places_disponibles: 84,
      statut: 'OUVERT',
      acces_pmr: true,
      accueil_animaux: false,
      sanitaires: true,
      restauration: true,
      date_derniere_maj: '2026-12-06 13:15:00',
    },
    {
      id_centre: 3,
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
      date_derniere_maj: '2026-12-06 12:50:00',
    },
    {
      id_centre: 4,
      nom: 'Halle des Sports de Castelnau',
      adresse: '18 chemin du Roc',
      commune: 'Castelnau-le-Lez',
      code_postal: '34170',
      latitude: 43.6365,
      longitude: 3.9012,
      capacite_max: 150,
      places_disponibles: 63,
      statut: 'OUVERT',
      acces_pmr: true,
      accueil_animaux: true,
      sanitaires: true,
      restauration: false,
      date_derniere_maj: '2026-12-06 13:05:00',
    },
    {
      id_centre: 5,
      nom: 'Espace Jacques Brel',
      adresse: '7 avenue de la Gare',
      commune: 'Lunel',
      code_postal: '34400',
      latitude: 43.6744,
      longitude: 4.1353,
      capacite_max: 110,
      places_disponibles: 48,
      statut: 'OUVERT',
      acces_pmr: false,
      accueil_animaux: true,
      sanitaires: true,
      restauration: true,
      date_derniere_maj: '2026-12-06 12:40:00',
    },
    {
      id_centre: 6,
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
      sanitaires: false,
      restauration: false,
      date_derniere_maj: '2026-12-06 13:10:00',
    },
  ];

  const alertesFallback = [
    {
      id_alerte: 1,
      type_alerte: 'CONSIGNE_OFFICIELLE',
      titre: 'Vigilance incendie secteur Garrigues',
      message:
        'Evitez les zones boisees et suivez les consignes des secours. Plusieurs centres sont ouverts.',
      date_emission: '2026-12-06 12:20:00',
      nom_zone: 'Secteur Garrigues',
      incident_ref: null,
    },
  ];

  const zonesFallback = [
    {
      id_zone: 2,
      nom_zone: 'Perimetre d evacuation Grabels Nord',
      type_zone: 'Evacuation',
      geometrie:
        '{"type":"Polygon","coordinates":[[[3.760,43.675],[3.815,43.680],[3.825,43.652],[3.790,43.640],[3.755,43.650],[3.760,43.675]]]}',
    },
  ];

  const statutLibelles = {
    OUVERT: 'Ouvert',
    COMPLET: 'Complet',
    FERME: 'Ferme',
  };

  let centresBruts = $state([]);
  let alertesActives = $state([]);
  let zonesActives = $state([]);
  let chargement = $state(true);
  let usingFallback = $state(false);
  let apiMessage = $state('');
  let derniereSync = $state('');

  let recherche = $state('');
  let uniquementOuverts = $state(false);
  let filtrePmr = $state(false);
  let filtreAnimaux = $state(false);
  let filtreSanitaires = $state(false);
  let filtreRestauration = $state(false);
  let tri = $state('places');

  let userPosition = $state(null);
  let geoConsentGranted = $state(false);
  let showGeoConsent = $state(false);
  let geoMessage = $state('');
  let geoLoading = $state(false);

  let selectedCentreId = $state(null);
  let lastTriggerEl = null;

  function normaliserTexte(valeur) {
    return String(valeur || '')
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .toLowerCase();
  }

  function normaliserCentre(raw) {
    return {
      id_centre: Number(raw.id_centre),
      nom: String(raw.nom || ''),
      adresse: String(raw.adresse || ''),
      commune: String(raw.commune || ''),
      code_postal: String(raw.code_postal || ''),
      latitude: Number(raw.latitude),
      longitude: Number(raw.longitude),
      capacite_max: Number(raw.capacite_max) || 0,
      places_disponibles: Number(raw.places_disponibles) || 0,
      statut: String(raw.statut || 'FERME'),
      acces_pmr: Boolean(Number(raw.acces_pmr)),
      accueil_animaux: Boolean(Number(raw.accueil_animaux)),
      sanitaires: Boolean(Number(raw.sanitaires)),
      restauration: Boolean(Number(raw.restauration)),
      date_derniere_maj: String(raw.date_derniere_maj || ''),
      distance_km: raw.distance_km != null ? Number(raw.distance_km) : null,
    };
  }

  function calculerDistanceKm(lat1, lng1, lat2, lng2) {
    const rayonTerreKm = 6371.0;
    const toRad = (deg) => (deg * Math.PI) / 180;
    const dLat = toRad(lat2 - lat1);
    const dLng = toRad(lng2 - lng1);
    const a =
      Math.sin(dLat / 2) ** 2 +
      Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLng / 2) ** 2;
    return Math.round(2 * rayonTerreKm * Math.asin(Math.min(1, Math.sqrt(a))) * 100) / 100;
  }

  function formatDistance(km) {
    if (km == null || Number.isNaN(km)) return '';
    if (km < 1) {
      return `${Math.round(km * 1000)} m`;
    }
    return `${km.toFixed(1).replace('.', ',')} km`;
  }

  function formatDateMaj(rawDate) {
    if (!rawDate) return 'Non renseignee';
    const normalized = String(rawDate).replace(' ', 'T');
    const parsed = new Date(normalized);
    if (Number.isNaN(parsed.getTime())) {
      return String(rawDate);
    }
    return new Intl.DateTimeFormat('fr-FR', {
      dateStyle: 'short',
      timeStyle: 'short',
    }).format(parsed);
  }

  async function fetchJsonAvecTimeout(url, timeoutMs = 4500) {
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), timeoutMs);
    try {
      const response = await fetch(url, {
        headers: { Accept: 'application/json' },
        signal: controller.signal,
      });
      if (!response.ok) {
        throw new Error(`HTTP ${response.status}`);
      }
      return await response.json();
    } finally {
      clearTimeout(timer);
    }
  }

  async function chargerDonnees() {
    chargement = true;
    apiMessage = '';

    const centresUrl = `${basePath}/api/index.php?route=centres`;
    const alertesUrl = `${basePath}/api/index.php?route=alertes`;
    const zonesUrl = `${basePath}/api/index.php?route=zones`;

    const [centresRes, alertesRes, zonesRes] = await Promise.allSettled([
      fetchJsonAvecTimeout(centresUrl),
      fetchJsonAvecTimeout(alertesUrl),
      fetchJsonAvecTimeout(zonesUrl),
    ]);

    if (
      centresRes.status === 'fulfilled' &&
      centresRes.value?.status === 'ok' &&
      Array.isArray(centresRes.value.centres)
    ) {
      centresBruts = centresRes.value.centres.map(normaliserCentre);
      usingFallback = false;
      apiMessage = 'Donnees synchronisees avec le serveur REFUGE.';
    } else {
      centresBruts = centresFallback.map(normaliserCentre);
      usingFallback = true;
      apiMessage =
        'API locale non detectee : affichage des donnees de demonstration hors ligne.';
    }

    if (
      alertesRes.status === 'fulfilled' &&
      alertesRes.value?.status === 'ok' &&
      Array.isArray(alertesRes.value.alertes)
    ) {
      alertesActives = alertesRes.value.alertes;
    } else {
      alertesActives = alertesFallback;
    }

    if (
      zonesRes.status === 'fulfilled' &&
      zonesRes.value?.status === 'ok' &&
      Array.isArray(zonesRes.value.zones)
    ) {
      zonesActives = zonesRes.value.zones;
    } else {
      zonesActives = zonesFallback;
    }

    derniereSync = new Intl.DateTimeFormat('fr-FR', { timeStyle: 'short' }).format(new Date());
    chargement = false;
  }

  onMount(() => {
    chargerDonnees();
  });

  let centresAvecDistance = $derived.by(() =>
    centresBruts.map((centre) => {
      if (userPosition) {
        return {
          ...centre,
          distance_km: calculerDistanceKm(
            userPosition.lat,
            userPosition.lng,
            centre.latitude,
            centre.longitude
          ),
        };
      }
      return { ...centre, distance_km: null };
    })
  );

  let centresFiltres = $derived.by(() => {
    const q = normaliserTexte(recherche.trim());
    return centresAvecDistance.filter((centre) => {
      if (uniquementOuverts && centre.statut !== 'OUVERT') return false;
      if (filtrePmr && !centre.acces_pmr) return false;
      if (filtreAnimaux && !centre.accueil_animaux) return false;
      if (filtreSanitaires && !centre.sanitaires) return false;
      if (filtreRestauration && !centre.restauration) return false;
      if (q !== '') {
        const cible = normaliserTexte(
          `${centre.nom} ${centre.adresse} ${centre.commune} ${centre.code_postal}`
        );
        if (!cible.includes(q)) return false;
      }
      return true;
    });
  });

  let centresTries = $derived.by(() => {
    const liste = [...centresFiltres];
    const ordreStatut = { OUVERT: 0, COMPLET: 1, FERME: 2 };

    if (tri === 'distance' && userPosition) {
      liste.sort((a, b) => (a.distance_km ?? Infinity) - (b.distance_km ?? Infinity));
    } else if (tri === 'maj') {
      liste.sort((a, b) => b.date_derniere_maj.localeCompare(a.date_derniere_maj));
    } else if (tri === 'nom') {
      liste.sort((a, b) => a.nom.localeCompare(b.nom, 'fr'));
    } else {
      liste.sort((a, b) => {
        const diffStatut = (ordreStatut[a.statut] ?? 9) - (ordreStatut[b.statut] ?? 9);
        if (diffStatut !== 0) return diffStatut;
        return b.places_disponibles - a.places_disponibles;
      });
    }
    return liste;
  });

  let selectedCentre = $derived(
    selectedCentreId == null
      ? null
      : centresAvecDistance.find((c) => c.id_centre === selectedCentreId) || null
  );

  let filtresActifs = $derived(
    recherche.trim() !== '' ||
      uniquementOuverts ||
      filtrePmr ||
      filtreAnimaux ||
      filtreSanitaires ||
      filtreRestauration
  );

  function reinitialiserFiltres() {
    recherche = '';
    uniquementOuverts = false;
    filtrePmr = false;
    filtreAnimaux = false;
    filtreSanitaires = false;
    filtreRestauration = false;
  }

  function cliquerGeolocalisation() {
    if (geoConsentGranted) {
      executerGeolocalisation();
    } else {
      showGeoConsent = true;
    }
  }

  function accepterGeolocalisation() {
    geoConsentGranted = true;
    showGeoConsent = false;
    executerGeolocalisation();
  }

  function refuserGeolocalisation() {
    geoConsentGranted = false;
    showGeoConsent = false;
    geoMessage =
      'Geolocalisation non activee. Vous pouvez rechercher par commune, code postal ou adresse.';
  }

  function supprimerPosition() {
    userPosition = null;
    geoConsentGranted = false;
    if (tri === 'distance') {
      tri = 'places';
    }
    geoMessage = 'Position GPS supprimee de cette session.';
  }

  function executerGeolocalisation() {
    if (!navigator.geolocation) {
      geoMessage = 'La geolocalisation n est pas prise en charge par ce navigateur.';
      return;
    }
    geoLoading = true;
    geoMessage = 'Recherche de votre position GPS en cours...';
    navigator.geolocation.getCurrentPosition(
      (pos) => {
        userPosition = {
          lat: pos.coords.latitude,
          lng: pos.coords.longitude,
        };
        tri = 'distance';
        geoLoading = false;
        geoMessage =
          'Position prise en compte uniquement pour cette session (non enregistree). Centres tries par distance.';
      },
      () => {
        geoLoading = false;
        geoMessage =
          'Acces GPS refuse ou indisponible. Utilisez la recherche par commune, code postal ou adresse.';
      },
      { enableHighAccuracy: false, timeout: 8000, maximumAge: 60000 }
    );
  }

  function ouvrirFiche(centre, triggerElement = null) {
    lastTriggerEl = triggerElement;
    selectedCentreId = centre.id_centre;
  }

  function fermerFiche() {
    selectedCentreId = null;
    if (
      lastTriggerEl &&
      lastTriggerEl.isConnected &&
      typeof lastTriggerEl.focus === 'function'
    ) {
      lastTriggerEl.focus();
    }
    lastTriggerEl = null;
  }

  function buildItineraireUrl(centre) {
    const base = `https://www.openstreetmap.org/directions`;
    if (userPosition) {
      return `${base}?engine=fossgis_osrm_car&route=${encodeURIComponent(`${userPosition.lat},${userPosition.lng};${centre.latitude},${centre.longitude}`)}`;
    }
    return `https://www.openstreetmap.org/?mlat=${encodeURIComponent(String(centre.latitude))}&mlon=${encodeURIComponent(String(centre.longitude))}#map=16/${centre.latitude}/${centre.longitude}`;
  }
</script>

<a class="skip-link" href="#liste-centres">Aller a la liste des centres</a>

{#if alertesActives.length > 0}
  <section class="alert-banner" aria-label="Alertes et consignes en cours">
    {#each alertesActives as alerte (alerte.id_alerte || alerte.titre)}
      <article class="alert-item">
        <div class="alert-head">
          <span class="badge badge-alerte">{alerte.type_alerte}</span>
          {#if alerte.nom_zone}
            <span class="badge badge-info">{alerte.nom_zone}</span>
          {/if}
        </div>
        <h2 class="alert-title">{alerte.titre}</h2>
        <p>{alerte.message}</p>
        <small>Emise le {formatDateMaj(alerte.date_emission)}</small>
      </article>
    {/each}
  </section>
{/if}

<section class="grid-layout" aria-labelledby="titre-portail">
  <div class="card map-panel">
    <div class="panel-header">
      <div>
        <h1 id="titre-portail">Centres d'hebergement d'urgence</h1>
        <p class="subtitle">
          Recherchez un lieu sur par commune, adresse ou via votre position GPS (sans compte requis).
        </p>
      </div>
      <button
        type="button"
        class="btn btn-secondary btn-sm"
        onclick={chargerDonnees}
        disabled={chargement}
      >
        {chargement ? 'Chargement...' : 'Actualiser'}
      </button>
    </div>

    <div class="status-bar" class:status-fallback={usingFallback} role="status" aria-live="polite">
      <span>
        {#if chargement}
          Chargement des centres depuis l'API REFUGE...
        {:else}
          {apiMessage}
          {#if derniereSync}
            (MAJ a {derniereSync})
          {/if}
        {/if}
      </span>
      {#if usingFallback && !chargement}
        <button type="button" class="link-btn" onclick={chargerDonnees}>Reessayer</button>
      {/if}
    </div>

    <form class="controls" role="search" onsubmit={(e) => e.preventDefault()}>
      <label class="sr-only" for="search-commune">
        Rechercher par commune, code postal, adresse ou nom du centre
      </label>
      <input
        id="search-commune"
        type="search"
        placeholder="Commune, code postal, adresse ou nom..."
        bind:value={recherche}
      />
      <div class="geo-actions">
        <button
          type="button"
          class="btn"
          onclick={cliquerGeolocalisation}
          disabled={geoLoading}
        >
          {#if geoLoading}
            Localisation...
          {:else if userPosition}
            Actualiser ma position
          {:else}
            Me localiser (GPS)
          {/if}
        </button>
        {#if userPosition}
          <button type="button" class="btn btn-secondary" onclick={supprimerPosition}>
            Supprimer ma position
          </button>
        {/if}
      </div>
    </form>

    {#if showGeoConsent}
      <div class="rgpd-consent" role="region" aria-labelledby="rgpd-geo-titre">
        <h2 id="rgpd-geo-titre">Consentement a la geolocalisation (RGPD)</h2>
        <p>
          Pour afficher les centres les plus proches par distance, REFUGE demande l'acces a votre
          position GPS. Cette donnee reste uniquement en memoire dans votre navigateur pendant la
          session : elle n'est ni enregistree ni transmise a des tiers.
        </p>
        <div class="rgpd-actions">
          <button type="button" class="btn btn-sm" onclick={accepterGeolocalisation}>
            Accepter et me localiser
          </button>
          <button type="button" class="btn btn-secondary btn-sm" onclick={refuserGeolocalisation}>
            Refuser
          </button>
        </div>
      </div>
    {/if}

    {#if geoMessage}
      <p class="geo-info" role="status" aria-live="polite">{geoMessage}</p>
    {/if}

    <fieldset class="filters">
      <legend class="sr-only">Filtrer les centres par disponibilite et equipements</legend>
      <label class="filter-chip">
        <input type="checkbox" bind:checked={uniquementOuverts} />
        <span>Ouverts uniquement</span>
      </label>
      <label class="filter-chip">
        <input type="checkbox" bind:checked={filtrePmr} />
        <span>Acces PMR</span>
      </label>
      <label class="filter-chip">
        <input type="checkbox" bind:checked={filtreAnimaux} />
        <span>Animaux acceptes</span>
      </label>
      <label class="filter-chip">
        <input type="checkbox" bind:checked={filtreSanitaires} />
        <span>Sanitaires</span>
      </label>
      <label class="filter-chip">
        <input type="checkbox" bind:checked={filtreRestauration} />
        <span>Restauration</span>
      </label>
      {#if filtresActifs}
        <button type="button" class="link-btn" onclick={reinitialiserFiltres}>
          Reinitialiser les filtres
        </button>
      {/if}
    </fieldset>

    <CarteCentres
      centres={centresTries}
      zones={zonesActives}
      {userPosition}
      {selectedCentreId}
      onSelectCentre={ouvrirFiche}
    />
  </div>

  <div class="card list-panel" id="liste-centres" tabindex="-1">
    <div class="list-header">
      <h2>Centres disponibles ({centresTries.length})</h2>
      <div class="sort-control">
        <label for="sort-centres">Trier par</label>
        <select id="sort-centres" bind:value={tri}>
          {#if userPosition}
            <option value="distance">Distance (plus proche)</option>
          {/if}
          <option value="places">Statut et places libres</option>
          <option value="maj">Derniere mise a jour</option>
          <option value="nom">Nom (A-Z)</option>
        </select>
      </div>
    </div>

    {#if userPosition && centresTries.length > 3}
      <p class="sort-info" role="status">
        Affichage des {centresTries.length} centres tries par distance croissante.
      </p>
    {/if}

    {#if chargement}
      <p>Chargement de la liste des centres...</p>
    {:else if centresTries.length === 0}
      <div class="empty-state">
        <p>Aucun centre ne correspond aux criteres selectionnes.</p>
        {#if filtresActifs}
          <button type="button" class="btn btn-secondary btn-sm" onclick={reinitialiserFiltres}>
            Afficher tous les centres
          </button>
        {/if}
      </div>
    {:else}
      <ul class="centre-list">
        {#each centresTries as centre, index (centre.id_centre)}
          <li
            class="centre-item"
            class:centre-selected={centre.id_centre === selectedCentreId}
          >
            <div class="centre-head">
              <div class="centre-title-wrap">
                {#if tri === 'distance' && userPosition}
                  <span class="rank-tag" aria-label="Position {index + 1}">#{index + 1}</span>
                {/if}
                <strong>{centre.nom}</strong>
              </div>
              <div class="centre-badges">
                {#if centre.distance_km != null}
                  <span class="badge badge-info">{formatDistance(centre.distance_km)}</span>
                {/if}
                <span
                  class="badge"
                  class:badge-ouvert={centre.statut === 'OUVERT'}
                  class:badge-complet={centre.statut === 'COMPLET'}
                  class:badge-ferme={centre.statut === 'FERME'}
                >
                  {statutLibelles[centre.statut] || centre.statut}
                </span>
              </div>
            </div>

            <p class="centre-addr">
              {centre.adresse}, {centre.code_postal} {centre.commune}
            </p>
            <p class="centre-meta">
              Places libres : <strong>{centre.places_disponibles}</strong> / {centre.capacite_max}
            </p>
            <p class="centre-services">
              {centre.acces_pmr ? 'PMR' : 'Sans PMR'} |
              {centre.accueil_animaux ? 'Animaux acceptes' : 'Sans animaux'} |
              {centre.sanitaires ? 'Sanitaires' : 'Sans sanitaires'} |
              {centre.restauration ? 'Restauration' : 'Sans restauration'}
            </p>
            <small class="centre-maj">
              Derniere mise a jour : {formatDateMaj(centre.date_derniere_maj)}
            </small>

            <div class="centre-actions">
              <button
                type="button"
                class="btn btn-sm"
                onclick={(e) => ouvrirFiche(centre, e.currentTarget)}
              >
                Voir la fiche detaillee
              </button>
              <a
                class="btn btn-secondary btn-sm"
                href={buildItineraireUrl(centre)}
                target="_blank"
                rel="noopener noreferrer"
                aria-label="Itineraire vers {centre.nom} sur OpenStreetMap (nouvel onglet)"
              >
                Itineraire
              </a>
            </div>
          </li>
        {/each}
      </ul>
    {/if}
  </div>
</section>

<FicheCentre
  centre={selectedCentre}
  {userPosition}
  dataSourceLabel={usingFallback
    ? 'Donnees locales de demonstration (API hors ligne)'
    : 'API REFUGE (Base de donnees)'}
  onClose={fermerFiche}
/>

<style>
  .skip-link {
    position: absolute;
    left: -9999px;
    top: 0;
    background: var(--primary);
    color: #ffffff;
    padding: 0.6rem 1rem;
    border-radius: var(--radius);
    z-index: 1500;
    font-weight: 600;
    text-decoration: none;
  }

  .skip-link:focus {
    left: 0.75rem;
    top: 0.75rem;
  }

  .alert-banner {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
    margin-bottom: 1rem;
  }

  .alert-item {
    background: var(--danger-bg);
    border: 1px solid #f5c2c0;
    border-left: 5px solid var(--accent);
    border-radius: var(--radius);
    padding: 0.85rem 1rem;
  }

  .alert-head {
    display: flex;
    flex-wrap: wrap;
    gap: 0.4rem;
    margin-bottom: 0.35rem;
  }

  .alert-title {
    margin: 0.25rem 0;
    font-size: 1.05rem;
  }

  .alert-item p {
    margin: 0.35rem 0;
  }

  .grid-layout {
    display: grid;
    grid-template-columns: 1fr;
    gap: 1rem;
  }

  @media (min-width: 960px) {
    .grid-layout {
      grid-template-columns: 1.35fr 1fr;
      gap: 1.25rem;
      align-items: start;
    }
  }

  h1,
  h2 {
    margin-top: 0;
  }

  h1 {
    font-size: 1.4rem;
    margin-bottom: 0.35rem;
  }

  @media (min-width: 768px) {
    h1 {
      font-size: 1.6rem;
    }
  }

  .panel-header {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 0.6rem;
    margin-bottom: 0.65rem;
  }

  @media (min-width: 640px) {
    .panel-header {
      flex-direction: row;
      justify-content: space-between;
      align-items: flex-start;
    }
  }

  .subtitle {
    color: var(--text-muted);
    margin: 0;
    font-size: 0.95rem;
  }

  .status-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    background: var(--info-bg);
    color: var(--info-text);
    border: 1px solid #bfd4ec;
    border-radius: var(--radius);
    padding: 0.5rem 0.75rem;
    font-size: 0.85rem;
    margin-bottom: 0.85rem;
  }

  .status-bar.status-fallback {
    background: var(--warn-bg);
    color: var(--warn-text);
    border-color: #ebd09c;
  }

  .controls {
    display: flex;
    flex-direction: column;
    gap: 0.6rem;
    margin-bottom: 0.75rem;
  }

  @media (min-width: 640px) {
    .controls {
      flex-direction: row;
      flex-wrap: wrap;
      align-items: stretch;
    }
  }

  .controls input {
    flex: 1;
    min-width: 0;
    min-height: 44px;
    padding: 0.55rem 0.75rem;
    border: 1px solid var(--border);
    border-radius: var(--radius);
    font-size: 1rem;
    font-family: inherit;
    background: var(--surface);
    color: var(--text);
  }

  .geo-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
  }

  .geo-actions .btn {
    flex: 1 1 auto;
  }

  .rgpd-consent {
    background: var(--info-bg);
    border: 1px solid #9ec0e6;
    border-left: 4px solid var(--primary);
    border-radius: var(--radius);
    padding: 0.85rem 1rem;
    margin-bottom: 0.75rem;
  }

  .rgpd-consent h2 {
    font-size: 1rem;
    margin: 0 0 0.35rem;
    color: var(--primary);
  }

  .rgpd-consent p {
    margin: 0 0 0.75rem;
    font-size: 0.9rem;
  }

  .rgpd-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
  }

  .geo-info {
    font-size: 0.88rem;
    color: var(--primary);
    margin: 0 0 0.75rem;
    font-weight: 500;
  }

  .filters {
    border: none;
    padding: 0;
    margin: 0 0 1rem;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.5rem;
  }

  .filter-chip {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    min-height: 40px;
    padding: 0.35rem 0.7rem;
    border: 1px solid var(--border);
    border-radius: var(--radius);
    background: var(--surface-alt);
    font-size: 0.9rem;
    cursor: pointer;
    user-select: none;
  }

  .filter-chip input {
    width: 18px;
    height: 18px;
    margin: 0;
    accent-color: var(--primary);
  }

  .link-btn {
    background: none;
    border: none;
    padding: 0.35rem 0.4rem;
    min-height: 40px;
    color: var(--primary);
    font-family: inherit;
    font-size: 0.88rem;
    font-weight: 600;
    text-decoration: underline;
    cursor: pointer;
  }

  .list-header {
    display: flex;
    flex-direction: column;
    gap: 0.6rem;
    margin-bottom: 0.85rem;
  }

  @media (min-width: 520px) {
    .list-header {
      flex-direction: row;
      justify-content: space-between;
      align-items: center;
    }
  }

  .list-header h2 {
    margin: 0;
    font-size: 1.2rem;
  }

  .sort-control {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.9rem;
  }

  .sort-control select {
    min-height: 40px;
    padding: 0.35rem 0.6rem;
    border: 1px solid var(--border);
    border-radius: var(--radius);
    background: var(--surface);
    color: var(--text);
    font-family: inherit;
    font-size: 0.95rem;
  }

  .sort-info {
    font-size: 0.88rem;
    color: var(--primary);
    margin: 0 0 0.75rem;
  }

  .empty-state {
    padding: 1rem;
    background: var(--surface-alt);
    border-radius: var(--radius);
    border: 1px solid var(--border);
  }

  .empty-state p {
    margin-top: 0;
  }

  .centre-list {
    list-style: none;
    padding: 0;
    margin: 0;
    display: flex;
    flex-direction: column;
    gap: 0.85rem;
  }

  @media (min-width: 960px) {
    .centre-list {
      max-height: 680px;
      overflow-y: auto;
      padding-right: 0.25rem;
    }
  }

  .centre-item {
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 0.9rem;
    background: var(--surface-alt);
  }

  .centre-item.centre-selected {
    border-color: var(--primary);
    box-shadow: 0 0 0 2px rgba(20, 54, 93, 0.2);
  }

  .centre-head {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: flex-start;
    gap: 0.5rem;
  }

  .centre-title-wrap {
    display: flex;
    align-items: center;
    gap: 0.45rem;
    flex-wrap: wrap;
  }

  .rank-tag {
    display: inline-block;
    background: var(--primary);
    color: #ffffff;
    font-size: 0.75rem;
    font-weight: 700;
    padding: 0.1rem 0.4rem;
    border-radius: 4px;
  }

  .centre-badges {
    display: flex;
    flex-wrap: wrap;
    gap: 0.35rem;
  }

  .centre-addr,
  .centre-meta,
  .centre-services {
    margin: 0.35rem 0;
    font-size: 0.9rem;
  }

  .centre-maj {
    display: block;
    color: var(--text-muted);
    margin-bottom: 0.65rem;
  }

  .centre-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
  }
</style>
