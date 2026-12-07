<script>
  import { onMount } from 'svelte';
  import L from 'leaflet';

  let {
    centres = [],
    zones = [],
    userPosition = null,
    selectedCentreId = null,
    onSelectCentre = () => {},
  } = $props();

  let mapElement;
  let mapInstance;
  let markersLayer;
  let zonesLayer;
  let lastViewSignature = '';

  const statutCouleurs = {
    OUVERT: '#136f3a',
    COMPLET: '#b45309',
    FERME: '#9b1c1c',
  };

  function formatDistance(km) {
    if (km == null || Number.isNaN(km)) return '';
    if (km < 1) {
      return `${Math.round(km * 1000)} m`;
    }
    return `${km.toFixed(1).replace('.', ',')} km`;
  }

  function createPopupContent(centre) {
    const wrapper = document.createElement('div');
    wrapper.className = 'leaflet-centre-popup';

    const title = document.createElement('strong');
    title.textContent = centre.nom;
    wrapper.appendChild(title);

    const addr = document.createElement('div');
    addr.textContent = `${centre.adresse}, ${centre.code_postal} ${centre.commune}`;
    wrapper.appendChild(addr);

    const status = document.createElement('div');
    status.textContent = `Statut : ${centre.statut} (${centre.places_disponibles}/${centre.capacite_max} places)`;
    wrapper.appendChild(status);

    if (centre.distance_km != null) {
      const dist = document.createElement('div');
      dist.textContent = `Distance : ${formatDistance(centre.distance_km)}`;
      wrapper.appendChild(dist);
    }

    const maj = document.createElement('small');
    maj.textContent = `MAJ : ${centre.date_derniere_maj}`;
    wrapper.appendChild(maj);

    const actions = document.createElement('div');
    actions.className = 'popup-actions';

    const detailBtn = document.createElement('button');
    detailBtn.type = 'button';
    detailBtn.className = 'popup-detail-btn';
    detailBtn.textContent = 'Voir la fiche detaillee';
    detailBtn.addEventListener('click', () => {
      onSelectCentre(centre, detailBtn);
    });
    actions.appendChild(detailBtn);
    wrapper.appendChild(actions);

    return wrapper;
  }

  function renderMarkers() {
    if (!mapInstance || !markersLayer) return;
    markersLayer.clearLayers();

    const boundsPoints = [];

    centres.forEach((centre) => {
      const lat = Number(centre.latitude);
      const lng = Number(centre.longitude);
      if (Number.isNaN(lat) || Number.isNaN(lng)) return;

      const isSelected = centre.id_centre === selectedCentreId;
      const color = statutCouleurs[centre.statut] || '#9b1c1c';

      const marker = L.circleMarker([lat, lng], {
        radius: isSelected ? 12 : 9,
        fillColor: color,
        color: isSelected ? '#102030' : '#ffffff',
        weight: isSelected ? 3 : 2,
        fillOpacity: 0.92,
      });

      marker.bindPopup(createPopupContent(centre));
      marker.addTo(markersLayer);
      boundsPoints.push([lat, lng]);
    });

    if (userPosition) {
      const userLatLng = [userPosition.lat, userPosition.lng];
      L.circleMarker(userLatLng, {
        radius: 9,
        fillColor: '#1d6fa5',
        color: '#ffffff',
        weight: 3,
        fillOpacity: 1,
      })
        .bindPopup('Votre position (utilisee uniquement pour cette session)')
        .addTo(markersLayer);
      boundsPoints.push(userLatLng);
    }

    // Recadre la carte uniquement quand la liste filtree ou la position GPS change
    const idsSig = centres.map((c) => c.id_centre).join(',');
    const posSig = userPosition ? `${userPosition.lat.toFixed(4)},${userPosition.lng.toFixed(4)}` : '';
    const viewSignature = `${idsSig}|${posSig}`;

    if (viewSignature !== lastViewSignature) {
      lastViewSignature = viewSignature;
      if (userPosition && centres.length > 0) {
        const nearestPoints = centres
          .slice(0, 4)
          .map((c) => [Number(c.latitude), Number(c.longitude)])
          .filter(([la, lo]) => !Number.isNaN(la) && !Number.isNaN(lo));
        nearestPoints.push([userPosition.lat, userPosition.lng]);
        mapInstance.fitBounds(nearestPoints, { padding: [36, 36], maxZoom: 12 });
      } else if (userPosition) {
        mapInstance.setView([userPosition.lat, userPosition.lng], 11);
      } else if (boundsPoints.length === 1) {
        mapInstance.setView(boundsPoints[0], 13);
      } else if (boundsPoints.length > 1) {
        mapInstance.fitBounds(boundsPoints, { padding: [32, 32], maxZoom: 12 });
      }
    }
  }

  function couleurZone(typeZone) {
    const t = String(typeZone || '').toLowerCase();
    if (t.includes('foyer')) return '#7f1d1d';
    if (t.includes('evacuation') || t.includes('évacuation')) return '#b83227';
    return '#d97706';
  }

  function renderZones() {
    if (!mapInstance || !zonesLayer) return;
    zonesLayer.clearLayers();

    zones.forEach((zone) => {
      if (!zone.geometrie) return;
      let geo = zone.geometrie;
      if (typeof geo === 'string') {
        try {
          geo = JSON.parse(geo);
        } catch {
          return;
        }
      }
      const color = couleurZone(zone.type_zone);
      const layer = L.geoJSON(geo, {
        style: {
          color,
          weight: 2,
          fillColor: color,
          fillOpacity: 0.2,
        },
        pointToLayer: (_feature, latlng) =>
          L.circleMarker(latlng, {
            radius: 8,
            color: '#ffffff',
            weight: 2,
            fillColor: color,
            fillOpacity: 0.9,
          }),
      });
      const label = `<strong>${zone.nom_zone || 'Zone d incident'}</strong><br>Type : ${zone.type_zone || 'Risque'}`;
      layer.bindPopup(label);
      layer.addTo(zonesLayer);
    });
  }

  onMount(() => {
    mapInstance = L.map(mapElement).setView([43.65, 4.1], 7);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: '&copy; OpenStreetMap contributors',
      maxZoom: 18,
    }).addTo(mapInstance);

    zonesLayer = L.layerGroup().addTo(mapInstance);
    markersLayer = L.layerGroup().addTo(mapInstance);
    renderZones();
    renderMarkers();

    return () => {
      mapInstance.remove();
    };
  });

  $effect(() => {
    centres;
    zones;
    userPosition;
    selectedCentreId;
    renderZones();
    renderMarkers();
  });
</script>

<div class="map-container">
  <div
    class="map-wrapper"
    bind:this={mapElement}
    role="region"
    aria-label="Carte interactive des centres d'hebergement"
  ></div>

  <ul class="map-legend" aria-label="Legende des marqueurs sur la carte">
    <li><span class="dot dot-ouvert" aria-hidden="true"></span> Centre ouvert</li>
    <li><span class="dot dot-complet" aria-hidden="true"></span> Centre complet</li>
    <li><span class="dot dot-ferme" aria-hidden="true"></span> Centre ferme</li>
    {#if zones.length > 0}
      <li><span class="dot dot-zone" aria-hidden="true"></span> Zone d'incident</li>
    {/if}
    {#if userPosition}
      <li><span class="dot dot-user" aria-hidden="true"></span> Votre position</li>
    {/if}
  </ul>
</div>

<style>
  .map-container {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
  }

  .map-wrapper {
    width: 100%;
    height: 280px;
    border-radius: var(--radius);
    border: 1px solid var(--border);
    z-index: 1;
  }

  @media (min-width: 768px) {
    .map-wrapper {
      height: 360px;
    }
  }

  @media (min-width: 1024px) {
    .map-wrapper {
      height: 410px;
    }
  }

  .map-legend {
    list-style: none;
    margin: 0;
    padding: 0;
    display: flex;
    flex-wrap: wrap;
    gap: 0.75rem 1.1rem;
    font-size: 0.85rem;
    color: var(--text-muted);
  }

  .map-legend li {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
  }

  .dot {
    width: 12px;
    height: 12px;
    border-radius: 50%;
    display: inline-block;
    border: 1px solid rgba(16, 32, 48, 0.25);
  }

  .dot-ouvert {
    background: #136f3a;
  }

  .dot-complet {
    background: #b45309;
  }

  .dot-ferme {
    background: #9b1c1c;
  }

  .dot-user {
    background: #1d6fa5;
  }

  .dot-zone {
    background: rgba(184, 50, 39, 0.35);
    border: 2px solid #b83227;
  }

  :global(.leaflet-centre-popup) {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
    font-size: 0.88rem;
    line-height: 1.35;
  }

  :global(.popup-actions) {
    margin-top: 0.3rem;
  }

  :global(.popup-detail-btn) {
    background: #14365d;
    color: #ffffff;
    border: none;
    border-radius: 4px;
    padding: 0.35rem 0.6rem;
    font-size: 0.82rem;
    font-weight: 600;
    cursor: pointer;
  }

  :global(.popup-detail-btn:hover) {
    background: #0d2642;
  }
</style>
