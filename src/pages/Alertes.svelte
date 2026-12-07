<script>
  import { onMount } from 'svelte';

  // Donnees de demonstration conformes au schema BDD (table ALERTE)
  const alertesDemo = [
    {
      id_alerte: 1,
      titre: 'Vigilance incendie secteur Garrigues',
      message:
        'Un feu de foret progresse dans le secteur des Garrigues. Evacuez les zones exposees et suivez les consignes des secours. Plusieurs centres d\'hebergement sont ouverts.',
      type_alerte: 'CONSIGNE_OFFICIELLE',
      date_emission: '2026-12-06 10:00',
      nom_zone: 'Montpellier',
      incident_ref: 'INC-2026-042',
      consignes: [
        'Evacuez calmement vers le centre d\'hebergement le plus proche',
        'Emportez vos documents d\'identite et medicaments essentiels',
        'Ne tentez pas d\'eteindre le feu vous-meme',
        'Suivez les consignes des forces de l\'ordre sur place',
      ],
    },
    {
      id_alerte: 2,
      titre: 'Ouverture du gymnase municipal Sud',
      message:
        'Le gymnase municipal Sud ouvre ses portes 24h/24 pour accueillir les personnes evacuees. Acces PMR, animaux acceptes, restauration sur place.',
      type_alerte: 'INFORMATION',
      date_emission: '2026-12-06 08:30',
      nom_zone: 'Montpellier',
      incident_ref: null,
      consignes: [
        'Presentez-vous a l\'accueil avec une piece d\'identite si possible',
        'Les animaux de compagnie sont acceptes',
      ],
    },
    {
      id_alerte: 3,
      titre: 'Recommandation de vigilance inondations',
      message:
        'Le niveau du Lez monte progressivement. Les riverains des zones inondables sont invites a la prudence et a preparer un kit d\'urgence.',
      type_alerte: 'RECOMMANDATION',
      date_emission: '2026-12-05 14:15',
      nom_zone: 'Nimes',
      incident_ref: 'INC-2026-039',
      consignes: [
        'Surveillez la montee des eaux',
        'Preparez un kit d\'urgence (documents, medicaments, eau potable)',
        'Ne vous engagez pas sur une route inondee',
      ],
    },
    {
      id_alerte: 4,
      titre: 'Vague de froid attendue cette nuit',
      message:
        'Une vague de froid est attendue dans le departement. Les temperatures pourraient descendre en dessous de -5 degres. Des centres d\'accueil chauffes sont ouverts.',
      type_alerte: 'ALERTE',
      date_emission: '2026-12-05 09:00',
      nom_zone: 'Aix-en-Provence',
      incident_ref: null,
      consignes: [
        'Limitez vos deplacements aux trajets indispensables',
        'Couvrez-vous chaudement en cas de sortie',
        'Signalez les personnes vulnerables isolees au 115',
      ],
    },
    {
      id_alerte: 5,
      titre: 'Distribution de repas chauds place de la Comedie',
      message:
        'La Croix-Rouge organise une distribution de repas chauds tous les soirs de 19h a 21h sur la place de la Comedie.',
      type_alerte: 'INFORMATION',
      date_emission: '2026-12-04 16:00',
      nom_zone: 'Montpellier',
      incident_ref: null,
      consignes: [],
    },
  ];

  const TYPES = [
    { valeur: 'INFORMATION', label: 'Information' },
    { valeur: 'RECOMMANDATION', label: 'Recommandation' },
    { valeur: 'ALERTE', label: 'Alerte' },
    { valeur: 'CONSIGNE_OFFICIELLE', label: 'Consigne officielle' },
  ];

  const basePath = (import.meta.env.BASE_URL || '/').replace(/\/$/, '');

  function parseDateSql(str) {
    if (!str) return new Date(0);
    const d = new Date(String(str).replace(' ', 'T'));
    return Number.isNaN(d.getTime()) ? new Date(0) : d;
  }

  let alertes = $state([]);
  let chargement = $state(true);
  let modeDemo = $state(false);
  let filtreType = $state('');
  let filtreCommune = $state('');
  let alerteOuverte = $state(null);

  let communes = $derived([...new Set(alertes.map((a) => a.nom_zone).filter(Boolean))].sort());

  let alertesFiltrees = $derived(
    alertes
      .filter((a) => {
        if (filtreType && a.type_alerte !== filtreType) return false;
        if (filtreCommune && a.nom_zone !== filtreCommune) return false;
        return true;
      })
      .sort((a, b) => parseDateSql(b.date_emission) - parseDateSql(a.date_emission))
  );

  onMount(async () => {
    try {
      const r = await fetch(`${basePath}/api/index.php?route=alertes`);
      if (!r.ok) throw new Error('Erreur serveur');
      const json = await r.json();
      if (json.status === 'ok' && json.alertes && json.alertes.length > 0) {
        alertes = json.alertes.map((a) => ({
          ...a,
          consignes: Array.isArray(a.consignes) ? a.consignes : [],
        }));
      } else {
        alertes = alertesDemo;
        modeDemo = true;
      }
    } catch {
      alertes = alertesDemo;
      modeDemo = true;
    } finally {
      chargement = false;
    }
  });

  function formaterDate(str) {
    const d = parseDateSql(str);
    if (d.getTime() === 0) return String(str || '');
    return d.toLocaleDateString('fr-FR', {
      day: 'numeric',
      month: 'long',
      year: 'numeric',
      hour: '2-digit',
      minute: '2-digit',
    });
  }

  function classeType(type) {
    if (type === 'INFORMATION') return 'badge-info';
    if (type === 'RECOMMANDATION') return 'badge-recommandation';
    if (type === 'ALERTE') return 'badge-alerte';
    if (type === 'CONSIGNE_OFFICIELLE') return 'badge-consigne';
    return '';
  }

  function bordureType(type) {
    if (type === 'INFORMATION') return 'bordure-info';
    if (type === 'RECOMMANDATION') return 'bordure-recommandation';
    if (type === 'ALERTE') return 'bordure-alerte';
    if (type === 'CONSIGNE_OFFICIELLE') return 'bordure-consigne';
    return '';
  }

  function labelType(type) {
    const t = TYPES.find((x) => x.valeur === type);
    return t ? t.label : type;
  }
</script>

<h1>Alertes en cours</h1>
<p class="intro">Consultez les alertes actives. Filtrez par commune ou type pour affiner.</p>

<!-- Filtres -->
<section class="card filtres" aria-label="Filtres des alertes">
  <div class="filtres-row">
    <div class="filtre-champ">
      <label for="filtre-type">Type</label>
      <select id="filtre-type" bind:value={filtreType}>
        <option value="">Tous les types</option>
        {#each TYPES as t}
          <option value={t.valeur}>{t.label}</option>
        {/each}
      </select>
    </div>
    <div class="filtre-champ">
      <label for="filtre-commune">Commune / zone</label>
      <select id="filtre-commune" bind:value={filtreCommune}>
        <option value="">Toutes</option>
        {#each communes as c}
          <option value={c}>{c}</option>
        {/each}
      </select>
    </div>
    {#if filtreType || filtreCommune}
      <button
        class="btn btn-secondary btn-reset"
        type="button"
        onclick={() => { filtreType = ''; filtreCommune = ''; }}
      >
        Reinitialiser
      </button>
    {/if}
  </div>
</section>

<!-- Contenu -->
{#if chargement}
  <p class="chargement" role="status" aria-live="polite">Chargement des alertes...</p>
{:else}
  {#if modeDemo}
    <div class="demo-banner" role="alert">
      Donnees de demonstration. L'API n'est pas disponible actuellement.
    </div>
  {/if}

  <p class="compteur" aria-live="polite">
    {alertesFiltrees.length} alerte{alertesFiltrees.length > 1 ? 's' : ''}
    {filtreType || filtreCommune ? ' (filtre actif)' : ''}
  </p>

  {#if alertesFiltrees.length === 0}
    <p class="vide">Aucune alerte ne correspond aux filtres selectionnes.</p>
  {:else}
    <ul class="liste-alertes" role="list">
      {#each alertesFiltrees as alerte (alerte.id_alerte)}
        <li class="card alerte-carte {bordureType(alerte.type_alerte)}">
          <div class="alerte-entete">
            <span class="badge {classeType(alerte.type_alerte)}">{labelType(alerte.type_alerte)}</span>
            <time datetime={alerte.date_emission}>{formaterDate(alerte.date_emission)}</time>
          </div>

          <h2>{alerte.titre}</h2>

          {#if alerte.nom_zone}
            <p class="alerte-zone">{alerte.nom_zone}</p>
          {/if}

          <p class="alerte-message">{alerte.message}</p>

          {#if alerte.consignes && alerte.consignes.length > 0}
            <button
              class="btn btn-secondary"
              type="button"
              onclick={() => (alerteOuverte = alerteOuverte === alerte.id_alerte ? null : alerte.id_alerte)}
              aria-expanded={alerteOuverte === alerte.id_alerte}
              aria-controls="consignes-{alerte.id_alerte}"
            >
              {alerteOuverte === alerte.id_alerte ? 'Masquer les consignes' : 'Consignes de securite'}
            </button>

            {#if alerteOuverte === alerte.id_alerte}
              <div
                id="consignes-{alerte.id_alerte}"
                class="consignes"
                role="region"
                aria-label="Consignes pour : {alerte.titre}"
              >
                <h3>Consignes de securite</h3>
                <ul>
                  {#each alerte.consignes as c}
                    <li>{c}</li>
                  {/each}
                </ul>
              </div>
            {/if}
          {/if}

          {#if alerte.incident_ref}
            <small class="alerte-ref">Ref. incident : {alerte.incident_ref}</small>
          {/if}
        </li>
      {/each}
    </ul>
  {/if}
{/if}

<style>
  h1 {
    margin-top: 0;
  }

  .intro {
    color: var(--text-muted);
    margin-top: -0.4rem;
    margin-bottom: 1.25rem;
  }

  /* Filtres */
  .filtres {
    margin-bottom: 1.25rem;
  }

  .filtres-row {
    display: flex;
    flex-wrap: wrap;
    gap: 1rem;
    align-items: flex-end;
  }

  .filtre-champ {
    display: flex;
    flex-direction: column;
    gap: 0.2rem;
    flex: 1;
    min-width: 180px;
  }

  .filtre-champ label {
    font-size: 0.85rem;
    font-weight: 600;
  }

  .filtre-champ select {
    padding: 0.5rem 0.75rem;
    border: 1px solid var(--border);
    border-radius: var(--radius);
    font-size: 0.95rem;
    background: var(--surface);
  }

  .btn-reset {
    white-space: nowrap;
  }

  /* Chargement et messages */
  .chargement {
    text-align: center;
    padding: 2rem;
    color: var(--text-muted);
  }

  .demo-banner {
    background: var(--warn-bg);
    color: var(--warn-text);
    border: 1px solid #e6c46e;
    border-radius: var(--radius);
    padding: 0.6rem 1rem;
    font-size: 0.88rem;
    margin-bottom: 1rem;
  }

  .compteur {
    font-size: 0.88rem;
    color: var(--text-muted);
    margin-bottom: 0.75rem;
  }

  .vide {
    text-align: center;
    padding: 2rem;
    color: var(--text-muted);
  }

  /* Liste */
  .liste-alertes {
    list-style: none;
    padding: 0;
    margin: 0;
    display: flex;
    flex-direction: column;
    gap: 1rem;
  }

  .alerte-carte {
    border-left-width: 5px;
    border-left-style: solid;
    border-left-color: var(--border);
  }

  .bordure-info {
    border-left-color: var(--primary);
  }

  .bordure-recommandation {
    border-left-color: #e68a00;
  }

  .bordure-alerte {
    border-left-color: var(--accent);
  }

  .bordure-consigne {
    border-left-color: #6f42c1;
  }

  .alerte-entete {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.5rem;
    margin-bottom: 0.4rem;
  }

  .alerte-entete time {
    font-size: 0.8rem;
    color: var(--text-muted);
  }

  /* Badges par type */
  .badge-info {
    background: #dbe9f7;
    color: var(--primary);
  }

  .badge-recommandation {
    background: var(--warn-bg);
    color: var(--warn-text);
  }

  .badge-alerte {
    background: var(--danger-bg);
    color: var(--danger-text);
  }

  .badge-consigne {
    background: #ede4f7;
    color: #4a1d8e;
  }

  h2 {
    font-size: 1.1rem;
    margin: 0 0 0.15rem;
  }

  .alerte-zone {
    font-size: 0.85rem;
    color: var(--text-muted);
    margin: 0 0 0.5rem;
  }

  .alerte-message {
    font-size: 0.95rem;
    line-height: 1.55;
    margin: 0 0 0.75rem;
  }

  .alerte-ref {
    display: block;
    margin-top: 0.5rem;
    font-size: 0.8rem;
    color: var(--text-muted);
  }

  /* Consignes */
  .consignes {
    margin-top: 0.75rem;
    padding: 0.9rem 1rem;
    background: var(--surface-alt);
    border-radius: var(--radius);
  }

  .consignes h3 {
    font-size: 0.92rem;
    margin: 0 0 0.4rem;
  }

  .consignes ul {
    margin: 0;
    padding-left: 1.25rem;
  }

  .consignes li {
    font-size: 0.9rem;
    line-height: 1.6;
    margin-bottom: 0.2rem;
  }

  /* Mobile */
  @media (max-width: 600px) {
    .filtres-row {
      flex-direction: column;
    }

    .filtre-champ {
      min-width: 100%;
    }

    .alerte-entete {
      flex-direction: column;
      align-items: flex-start;
    }
  }
</style>
