import { defineConfig } from 'vite';
import { svelte } from '@sveltejs/vite-plugin-svelte';

const devCentres = [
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
    acces_pmr: 1,
    accueil_animaux: 1,
    sanitaires: 1,
    restauration: 1,
    date_derniere_maj: '2026-12-06 15:30:00',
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
    acces_pmr: 1,
    accueil_animaux: 0,
    sanitaires: 1,
    restauration: 1,
    date_derniere_maj: '2026-12-06 15:15:00',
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
    acces_pmr: 1,
    accueil_animaux: 0,
    sanitaires: 1,
    restauration: 1,
    date_derniere_maj: '2026-12-06 14:50:00',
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
    acces_pmr: 1,
    accueil_animaux: 1,
    sanitaires: 1,
    restauration: 0,
    date_derniere_maj: '2026-12-06 15:05:00',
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
    acces_pmr: 0,
    accueil_animaux: 1,
    sanitaires: 1,
    restauration: 1,
    date_derniere_maj: '2026-12-06 14:40:00',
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
    acces_pmr: 0,
    accueil_animaux: 1,
    sanitaires: 0,
    restauration: 0,
    date_derniere_maj: '2026-12-06 15:10:00',
  },
];

const devAlertes = [
  {
    id_alerte: 1,
    type_alerte: 'CONSIGNE_OFFICIELLE',
    titre: 'Vigilance incendie secteur Garrigues',
    message:
      'Evitez les zones boisees et suivez les consignes des secours. Plusieurs centres sont ouverts.',
    date_emission: '2026-12-06 14:20:00',
    nom_zone: 'Secteur Garrigues',
    incident_ref: 'INC-2026-001',
  },
];

const devIncidents = [
  {
    id_incident: 1,
    reference: 'INC-2026-001',
    type_incident: 'Incendie de foret',
    gravite: 'ELEVE',
    description: 'Depart de feu actif au nord du massif des Garrigues.',
    date_debut: '2026-12-06 13:45:00',
    statut: 'EN_COURS',
  },
];

const devZones = [
  {
    id_zone: 2,
    nom_zone: 'Perimetre d evacuation Grabels Nord',
    type_zone: 'Evacuation',
    geometrie:
      '{"type":"Polygon","coordinates":[[[3.760,43.675],[3.815,43.680],[3.825,43.652],[3.790,43.640],[3.755,43.650],[3.760,43.675]]]}',
    id_incident: 1,
  },
];

/**
 * Repond aux appels /api/index.php en dev local (npm run dev) sans exiger PHP.
 * En production sur le VPS, Apache execute directement api/index.php avec MariaDB.
 */
function localPhpMockPlugin() {
  return {
    name: 'refuge-local-php-mock',
    configureServer(server) {
      server.middlewares.use((req, res, next) => {
        const url = new URL(req.url, 'http://localhost');
        if (url.pathname !== '/api/index.php') {
          next();
          return;
        }

        res.setHeader('Content-Type', 'application/json; charset=utf-8');
        const route = url.searchParams.get('route') || '';

        if (route === 'health') {
          res.end(
            JSON.stringify({
              status: 'ok',
              app: 'REFUGE',
              env: 'development',
              timestamp: new Date().toISOString(),
            })
          );
          return;
        }
        if (route === 'centres') {
          res.end(JSON.stringify({ status: 'ok', centres: devCentres }));
          return;
        }
        if (route === 'alertes') {
          res.end(JSON.stringify({ status: 'ok', alertes: devAlertes }));
          return;
        }
        if (route === 'incidents') {
          res.end(JSON.stringify({ status: 'ok', incidents: devIncidents }));
          return;
        }
        if (route === 'zones') {
          res.end(JSON.stringify({ status: 'ok', zones: devZones }));
          return;
        }

        res.statusCode = 404;
        res.end(JSON.stringify({ status: 'error', message: 'Route API introuvable.' }));
      });
    },
  };
}

export default defineConfig(({ mode }) => ({
  base: mode === 'production' ? '/refuge/' : '/',
  plugins: [svelte(), localPhpMockPlugin()],
  server: {
    port: 5173,
    strictPort: false,
  },
  build: {
    outDir: 'dist',
    emptyOutDir: true,
  },
}));
