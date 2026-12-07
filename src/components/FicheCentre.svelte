<script>
  let {
    centre = null,
    userPosition = null,
    dataSourceLabel = 'API REFUGE',
    onClose = () => {},
  } = $props();

  let closeButtonEl = $state(null);

  const statutLibelles = {
    OUVERT: 'Ouvert',
    COMPLET: 'Complet',
    FERME: 'Ferme',
  };

  let placesOccupees = $derived(
    centre ? Math.max(0, centre.capacite_max - centre.places_disponibles) : 0
  );

  let tauxOccupation = $derived(
    centre && centre.capacite_max > 0
      ? Math.min(100, Math.round((placesOccupees / centre.capacite_max) * 100))
      : 0
  );

  let osmItineraireUrl = $derived.by(() => {
    if (!centre) return '#';
    const dest = `${centre.latitude},${centre.longitude}`;
    if (userPosition) {
      return `https://www.openstreetmap.org/directions?engine=fossgis_osrm_car&route=${encodeURIComponent(`${userPosition.lat},${userPosition.lng};${dest}`)}`;
    }
    return `https://www.openstreetmap.org/?mlat=${encodeURIComponent(String(centre.latitude))}&mlon=${encodeURIComponent(String(centre.longitude))}#map=16/${centre.latitude}/${centre.longitude}`;
  });

  let googleMapsItineraireUrl = $derived.by(() => {
    if (!centre) return '#';
    const base = `https://www.google.com/maps/dir/?api=1&destination=${centre.latitude},${centre.longitude}`;
    if (userPosition) {
      return `${base}&origin=${userPosition.lat},${userPosition.lng}`;
    }
    return base;
  });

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

  function handleKeydown(event) {
    if (centre && event.key === 'Escape') {
      event.stopPropagation();
      onClose();
    }
  }

  $effect(() => {
    if (centre && closeButtonEl) {
      closeButtonEl.focus();
    }
  });
</script>

<svelte:window onkeydown={handleKeydown} />

{#if centre}
  <div class="modal-backdrop">
    <button
      type="button"
      class="backdrop-dismiss"
      tabindex="-1"
      aria-label="Fermer la fiche du centre"
      onclick={onClose}
    ></button>
    <div
      class="fiche-dialog card"
      role="dialog"
      aria-modal="true"
      aria-labelledby="fiche-centre-titre"
      tabindex="-1"
    >
      <div class="fiche-header">
        <div class="fiche-title-group">
          <span
            class="badge"
            class:badge-ouvert={centre.statut === 'OUVERT'}
            class:badge-complet={centre.statut === 'COMPLET'}
            class:badge-ferme={centre.statut === 'FERME'}
          >
            {statutLibelles[centre.statut] || centre.statut}
          </span>
          <h2 id="fiche-centre-titre">{centre.nom}</h2>
        </div>

        <button
          bind:this={closeButtonEl}
          type="button"
          class="btn btn-secondary btn-sm"
          onclick={onClose}
          aria-label="Fermer la fiche detaillee de {centre.nom}"
        >
          Fermer
        </button>
      </div>

      <div class="fiche-section">
        <h3>Localisation</h3>
        <p class="fiche-address">
          {centre.adresse}<br />
          {centre.code_postal} {centre.commune}
        </p>
        {#if centre.distance_km != null}
          <p class="fiche-distance">
            Distance estimee depuis votre position :
            <strong>{formatDistance(centre.distance_km)}</strong>
          </p>
        {/if}
        <p class="fiche-coords">
          Coordonnees GPS : {Number(centre.latitude).toFixed(5)}, {Number(centre.longitude).toFixed(5)}
        </p>
      </div>

      <div class="fiche-section">
        <h3>Capacite d'accueil</h3>
        <p class="fiche-places">
          <strong>{centre.places_disponibles}</strong> places disponibles sur
          <strong>{centre.capacite_max}</strong> ({tauxOccupation} % occupe)
        </p>
        <div
          class="capacity-track"
          role="progressbar"
          aria-label="Taux d'occupation des places"
          aria-valuemin="0"
          aria-valuemax={centre.capacite_max}
          aria-valuenow={placesOccupees}
        >
          <div
            class="capacity-fill"
            class:fill-ok={centre.statut === 'OUVERT'}
            class:fill-warn={centre.statut === 'COMPLET'}
            class:fill-danger={centre.statut === 'FERME'}
            style="width: {tauxOccupation}%"
          ></div>
        </div>
      </div>

      <div class="fiche-section">
        <h3>Services et equipements</h3>
        <ul class="services-grid">
          <li class="service-item" class:service-ok={centre.acces_pmr}>
            <span class="service-name">Accessibilite PMR</span>
            <span class="service-state">
              {centre.acces_pmr ? 'Accessible' : 'Non adapte'}
            </span>
          </li>
          <li class="service-item" class:service-ok={centre.accueil_animaux}>
            <span class="service-name">Accueil des animaux</span>
            <span class="service-state">
              {centre.accueil_animaux ? 'Acceptes' : 'Non acceptes'}
            </span>
          </li>
          <li class="service-item" class:service-ok={centre.sanitaires}>
            <span class="service-name">Sanitaires</span>
            <span class="service-state">
              {centre.sanitaires ? 'Disponibles' : 'Non disponibles'}
            </span>
          </li>
          <li class="service-item" class:service-ok={centre.restauration}>
            <span class="service-name">Restauration</span>
            <span class="service-state">
              {centre.restauration ? 'Disponible' : 'Non disponible'}
            </span>
          </li>
        </ul>
      </div>

      <div class="fiche-section fiche-freshness">
        <h3>Fiabilite des informations</h3>
        <p>
          Derniere mise a jour : <strong>{formatDateMaj(centre.date_derniere_maj)}</strong>
        </p>
        <p class="fiche-source">Source : {dataSourceLabel}</p>
      </div>

      <div class="fiche-actions">
        <a
          class="btn"
          href={osmItineraireUrl}
          target="_blank"
          rel="noopener noreferrer"
          aria-label="Calculer l'itineraire vers {centre.nom} sur OpenStreetMap (nouvel onglet)"
        >
          Itineraire OpenStreetMap (nouvel onglet)
        </a>
        <a
          class="btn btn-secondary"
          href={googleMapsItineraireUrl}
          target="_blank"
          rel="noopener noreferrer"
          aria-label="Ouvrir l'itineraire vers {centre.nom} dans Google Maps (nouvel onglet)"
        >
          Ouvrir dans Google Maps (nouvel onglet)
        </a>
      </div>
    </div>
  </div>
{/if}

<style>
  .modal-backdrop {
    position: fixed;
    inset: 0;
    z-index: 1200;
    background: rgba(16, 32, 48, 0.6);
    display: flex;
    align-items: flex-end;
    justify-content: center;
    padding: 0;
  }

  .backdrop-dismiss {
    position: absolute;
    inset: 0;
    border: none;
    background: transparent;
    padding: 0;
    cursor: pointer;
  }

  .fiche-dialog {
    position: relative;
    z-index: 1;
    width: 100%;
    max-height: 92vh;
    overflow-y: auto;
    border-radius: 12px 12px 0 0;
    padding: 1.15rem 1rem 1.5rem;
    box-shadow: 0 12px 32px rgba(16, 32, 48, 0.28);
  }

  @media (min-width: 640px) {
    .modal-backdrop {
      align-items: center;
      padding: 1rem;
    }

    .fiche-dialog {
      max-width: 600px;
      max-height: 88vh;
      border-radius: var(--radius);
      padding: 1.5rem;
    }
  }

  .fiche-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 0.75rem;
    border-bottom: 1px solid var(--border);
    padding-bottom: 0.9rem;
    margin-bottom: 1rem;
  }

  .fiche-title-group {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 0.45rem;
  }

  .fiche-title-group h2 {
    margin: 0;
    font-size: 1.25rem;
    line-height: 1.3;
  }

  .fiche-section {
    margin-bottom: 1.1rem;
  }

  .fiche-section h3 {
    margin: 0 0 0.4rem;
    font-size: 0.95rem;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    color: var(--primary);
  }

  .fiche-address,
  .fiche-places {
    margin: 0 0 0.35rem;
  }

  .fiche-distance {
    margin: 0.35rem 0;
    color: var(--primary);
  }

  .fiche-coords,
  .fiche-source {
    margin: 0.2rem 0 0;
    font-size: 0.85rem;
    color: var(--text-muted);
  }

  .capacity-track {
    width: 100%;
    height: 10px;
    background: var(--surface-alt);
    border: 1px solid var(--border);
    border-radius: 999px;
    overflow: hidden;
  }

  .capacity-fill {
    height: 100%;
    transition: width 0.2s ease;
  }

  .fill-ok {
    background: var(--ok-text);
  }

  .fill-warn {
    background: var(--warn-text);
  }

  .fill-danger {
    background: var(--danger-text);
  }

  .services-grid {
    list-style: none;
    padding: 0;
    margin: 0;
    display: grid;
    grid-template-columns: 1fr;
    gap: 0.5rem;
  }

  @media (min-width: 480px) {
    .services-grid {
      grid-template-columns: 1fr 1fr;
    }
  }

  .service-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 0.5rem;
    padding: 0.55rem 0.75rem;
    border-radius: var(--radius);
    background: var(--surface-alt);
    border: 1px solid var(--border);
    font-size: 0.9rem;
  }

  .service-item.service-ok {
    background: var(--ok-bg);
    border-color: #b7dfc4;
  }

  .service-name {
    font-weight: 600;
  }

  .service-state {
    font-size: 0.85rem;
    color: var(--text-muted);
  }

  .service-item.service-ok .service-state {
    color: var(--ok-text);
    font-weight: 600;
  }

  .fiche-freshness p {
    margin: 0.2rem 0;
  }

  .fiche-actions {
    display: flex;
    flex-direction: column;
    gap: 0.6rem;
    margin-top: 1.25rem;
    padding-top: 1rem;
    border-top: 1px solid var(--border);
  }

  @media (min-width: 520px) {
    .fiche-actions {
      flex-direction: row;
      flex-wrap: wrap;
    }
  }
</style>
