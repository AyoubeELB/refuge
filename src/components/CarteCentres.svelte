<script>
  import { onMount } from 'svelte';
  import L from 'leaflet';

  let { centres = [], userPosition = null } = $props();

  let mapElement;
  let mapInstance;
  let markersLayer;

  function renderMarkers() {
    if (!mapInstance || !markersLayer) return;
    markersLayer.clearLayers();

    centres.forEach((centre) => {
      const color =
        centre.statut === 'OUVERT'
          ? '#136f3a'
          : centre.statut === 'COMPLET'
            ? '#b45309'
            : '#9b1c1c';

      const marker = L.circleMarker([centre.latitude, centre.longitude], {
        radius: 9,
        fillColor: color,
        color: '#ffffff',
        weight: 2,
        fillOpacity: 0.9,
      });

      marker.bindPopup(
        `<strong>${centre.nom}</strong><br>` +
          `${centre.adresse} (${centre.commune})<br>` +
          `Statut : <strong>${centre.statut}</strong> (${centre.places_disponibles}/${centre.capacite_max} places)<br>` +
          `<small>MAJ : ${centre.date_derniere_maj}</small>`
      );
      marker.addTo(markersLayer);
    });

    if (userPosition) {
      L.circleMarker([userPosition.lat, userPosition.lng], {
        radius: 8,
        fillColor: '#1d6fa5',
        color: '#ffffff',
        weight: 2,
        fillOpacity: 1,
      })
        .bindPopup('Votre position (geolocalisation autorisee)')
        .addTo(markersLayer);
      mapInstance.setView([userPosition.lat, userPosition.lng], 11);
    }
  }

  onMount(() => {
    mapInstance = L.map(mapElement).setView([43.6, 3.88], 7);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: '&copy; OpenStreetMap contributors',
      maxZoom: 18,
    }).addTo(mapInstance);

    markersLayer = L.layerGroup().addTo(mapInstance);
    renderMarkers();

    return () => {
      mapInstance.remove();
    };
  });

  $effect(() => {
    centres;
    userPosition;
    renderMarkers();
  });
</script>

<div class="map-wrapper" bind:this={mapElement} role="region" aria-label="Carte des centres"></div>

<style>
  .map-wrapper {
    width: 100%;
    height: 380px;
    border-radius: var(--radius);
    border: 1px solid var(--border);
    z-index: 1;
  }
</style>
