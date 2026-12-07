<script>
  import { onMount } from 'svelte';
  import { apiRequest } from '../lib/apiClient.js';

  let { utilisateur = null } = $props();

  let comptes = $state([
    { id_utilisateur: 1, email: 'admin@refuge.fr', role: 'ADMIN', date_creation: '2026-11-15' },
    { id_utilisateur: 2, email: 'agent.herault@refuge.fr', role: 'AGENT', date_creation: '2026-11-20' },
    { id_utilisateur: 3, email: 'citoyen.sud@exemple.fr', role: 'CITOYEN', date_creation: '2026-12-01' },
  ]);

  let historique = $state([
    {
      id_historique: 101,
      date_action: '2026-12-06 14:10',
      agent: 'agent.herault@refuge.fr',
      centre: 'Gymnase Municipal Sud',
      type_action: 'MODIF_PLACES',
      ancienne_valeur: '160',
      nouvelle_valeur: '142',
    },
    {
      id_historique: 100,
      date_action: '2026-12-06 13:50',
      agent: 'agent.herault@refuge.fr',
      centre: 'Salle Polyvalente Jean Moulin',
      type_action: 'MODIF_STATUT',
      ancienne_valeur: 'OUVERT',
      nouvelle_valeur: 'COMPLET',
    },
  ]);

  let nouvelEmail = $state('');
  let nouveauMdp = $state('');
  let nouveauRole = $state('AGENT');
  let filtreAction = $state('');
  let message = $state('');
  let erreur = $state('');

  let estAdmin = $derived(utilisateur && utilisateur.role === 'ADMIN');

  let historiqueFiltre = $derived(
    historique.filter((h) => {
      if (!filtreAction.trim()) return true;
      const q = filtreAction.trim().toLowerCase();
      return `${h.centre} ${h.agent} ${h.type_action}`.toLowerCase().includes(q);
    })
  );

  async function chargerDonneesAdmin() {
    if (!estAdmin) return;
    const [usersRes, histRes] = await Promise.allSettled([
      apiRequest('utilisateurs'),
      apiRequest('historique'),
    ]);
    if (usersRes.status === 'fulfilled' && Array.isArray(usersRes.value.utilisateurs)) {
      comptes = usersRes.value.utilisateurs;
    }
    if (histRes.status === 'fulfilled' && Array.isArray(histRes.value.historique)) {
      historique = histRes.value.historique;
    }
  }

  onMount(chargerDonneesAdmin);

  async function changerRole(idUtilisateur, role) {
    erreur = '';
    message = '';
    try {
      const res = await apiRequest('utilisateurs', {
        method: 'PUT',
        params: { id: idUtilisateur },
        body: { role },
      });
      if (res.utilisateur) {
        comptes = comptes.map((c) => (c.id_utilisateur === idUtilisateur ? res.utilisateur : c));
      }
      message = `Habilitation mise a jour (${role}).`;
    } catch (err) {
      if (err.network) {
        comptes = comptes.map((c) => (c.id_utilisateur === idUtilisateur ? { ...c, role } : c));
        message = `Habilitation mise a jour (${role}, mode local).`;
      } else {
        erreur = err.message || 'Impossible de modifier ce role.';
      }
    }
  }

  async function ajouterCompte(event) {
    event.preventDefault();
    erreur = '';
    message = '';
    if (!nouvelEmail.trim()) return;

    const mdp = nouveauMdp.trim() || 'RefugeAgent2026';
    try {
      const res = await apiRequest('utilisateurs', {
        method: 'POST',
        body: {
          email: nouvelEmail.trim().toLowerCase(),
          mot_de_passe: mdp,
          role: nouveauRole,
        },
      });
      if (res.utilisateur) {
        comptes = [res.utilisateur, ...comptes];
      }
      message = 'Compte cree.';
    } catch (err) {
      if (err.network) {
        comptes = [
          ...comptes,
          {
            id_utilisateur: Date.now(),
            email: nouvelEmail.trim().toLowerCase(),
            role: nouveauRole,
            date_creation: new Date().toISOString().slice(0, 10),
          },
        ];
        message = 'Compte ajoute (mode local).';
      } else {
        erreur = err.message || 'Creation du compte impossible.';
        return;
      }
    }
    nouvelEmail = '';
    nouveauMdp = '';
  }

  async function supprimerCompte(idUtilisateur) {
    erreur = '';
    message = '';
    try {
      await apiRequest('utilisateurs', {
        method: 'DELETE',
        params: { id: idUtilisateur },
      });
      comptes = comptes.filter((c) => c.id_utilisateur !== idUtilisateur);
      message = 'Compte supprime.';
    } catch (err) {
      if (err.network) {
        comptes = comptes.filter((c) => c.id_utilisateur !== idUtilisateur);
        message = 'Compte retire (mode local).';
      } else {
        erreur = err.message || 'Suppression impossible.';
      }
    }
  }
</script>

{#if !estAdmin}
  <section class="card">
    <h1>Administration systeme</h1>
    <p class="muted">
      Acces strictement reserve au role ADMIN. Connectez-vous avec un compte administrateur depuis
      la page Connexion.
    </p>
  </section>
{:else}
  <section class="admin-page">
    <div class="card">
      <h1>Administration des comptes et habilitations</h1>
      <p class="muted">Administrateur connecte : <strong>{utilisateur.email}</strong></p>

      {#if erreur}
        <p class="err-box" role="alert">{erreur}</p>
      {/if}
      {#if message}
        <p class="feedback" role="status">{message}</p>
      {/if}

      <form class="add-form" onsubmit={ajouterCompte}>
        <label class="sr-only" for="admin-new-email">Email du nouvel utilisateur</label>
        <input
          id="admin-new-email"
          type="email"
          required
          placeholder="nouvel.agent@refuge.fr"
          bind:value={nouvelEmail}
        />
        <label class="sr-only" for="admin-new-pwd">Mot de passe provisoire</label>
        <input
          id="admin-new-pwd"
          type="password"
          minlength="10"
          placeholder="Mot de passe provisoire (10 car. min)"
          bind:value={nouveauMdp}
        />
        <select bind:value={nouveauRole} aria-label="Role a attribuer">
          <option value="AGENT">AGENT</option>
          <option value="ADMIN">ADMIN</option>
          <option value="CITOYEN">CITOYEN</option>
        </select>
        <button type="submit" class="btn">Creer le compte</button>
      </form>

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Email</th>
              <th>Role</th>
              <th>Creation</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            {#each comptes as compte}
              <tr>
                <td>{compte.email}</td>
                <td>
                  <select
                    aria-label={`Role de ${compte.email}`}
                    value={compte.role}
                    onchange={(e) => changerRole(compte.id_utilisateur, e.currentTarget.value)}
                  >
                    <option value="CITOYEN">CITOYEN</option>
                    <option value="AGENT">AGENT</option>
                    <option value="ADMIN">ADMIN</option>
                  </select>
                </td>
                <td>{compte.date_creation}</td>
                <td>
                  <button
                    type="button"
                    class="btn btn-secondary btn-sm"
                    onclick={() => supprimerCompte(compte.id_utilisateur)}
                  >
                    Supprimer
                  </button>
                </td>
              </tr>
            {/each}
          </tbody>
        </table>
      </div>
    </div>

    <div class="card">
      <div class="head-row">
        <h2>Journal d'audit (HISTORIQUE_MAJ)</h2>
        <input
          type="search"
          placeholder="Filtrer par centre, agent ou action..."
          bind:value={filtreAction}
        />
      </div>

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Date</th>
              <th>Agent</th>
              <th>Centre</th>
              <th>Action</th>
              <th>Ancienne valeur</th>
              <th>Nouvelle valeur</th>
            </tr>
          </thead>
          <tbody>
            {#each historiqueFiltre as ligne}
              <tr>
                <td>{ligne.date_action}</td>
                <td>{ligne.agent}</td>
                <td>{ligne.centre}</td>
                <td><code>{ligne.type_action}</code></td>
                <td>{ligne.ancienne_valeur || '-'}</td>
                <td><strong>{ligne.nouvelle_valeur}</strong></td>
              </tr>
            {/each}
          </tbody>
        </table>
      </div>
    </div>
  </section>
{/if}

<style>
  .admin-page {
    display: flex;
    flex-direction: column;
    gap: 1.25rem;
  }

  h1,
  h2 {
    margin-top: 0;
  }

  .muted {
    color: var(--text-muted);
  }

  .feedback {
    padding: 0.5rem 0.75rem;
    background: var(--ok-bg);
    color: var(--ok-text);
    border-radius: var(--radius);
  }

  .err-box {
    padding: 0.5rem 0.75rem;
    background: var(--danger-bg);
    color: var(--danger-text);
    border-radius: var(--radius);
  }

  .add-form {
    display: flex;
    flex-wrap: wrap;
    gap: 0.6rem;
    margin: 1rem 0;
  }

  .add-form input,
  .add-form select,
  .head-row input,
  td select {
    padding: 0.5rem 0.65rem;
    border: 1px solid var(--border);
    border-radius: var(--radius);
  }

  .add-form input {
    flex: 1;
    min-width: 200px;
  }

  .head-row {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
    gap: 0.75rem;
    margin-bottom: 0.85rem;
  }

  .table-wrap {
    overflow-x: auto;
  }

  table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.92rem;
  }

  th,
  td {
    text-align: left;
    padding: 0.6rem 0.75rem;
    border-bottom: 1px solid var(--border);
  }

  th {
    background: var(--surface-alt);
  }

  .btn-sm {
    padding: 0.3rem 0.6rem;
    font-size: 0.84rem;
  }
</style>
