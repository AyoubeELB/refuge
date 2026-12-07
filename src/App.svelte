<script>
  import { onMount } from 'svelte';
  import Accueil from './pages/Accueil.svelte';
  import Alertes from './pages/Alertes.svelte';
  import MentionsRgpd from './pages/MentionsRgpd.svelte';
  import Connexion from './pages/Connexion.svelte';
  import Agent from './pages/Agent.svelte';
  import Admin from './pages/Admin.svelte';
  import { chargerSession, sauvegarderSession } from './lib/authStore.js';

  const basePath = (import.meta.env.BASE_URL || '/').replace(/\/$/, '');
  const routesValides = ['/alertes', '/rgpd', '/connexion', '/agent', '/admin'];

  function getRouteFromLocation() {
    let path = window.location.pathname;
    if (basePath && path.startsWith(basePath)) {
      path = path.slice(basePath.length);
    }
    path = path.replace(/\/+$/, '') || '/';
    if (routesValides.includes(path)) {
      return path;
    }
    return '/';
  }

  let currentRoute = $state(getRouteFromLocation());
  let utilisateur = $state(chargerSession());

  function navigate(route, event) {
    if (event) event.preventDefault();
    const targetUrl = `${basePath}${route === '/' ? '/' : route}`;
    if (window.location.pathname !== targetUrl) {
      window.history.pushState({}, '', targetUrl);
    }
    currentRoute = route;
  }

  function handleAuthChange(nouvelUtilisateur) {
    utilisateur = nouvelUtilisateur;
    sauvegarderSession(nouvelUtilisateur);
  }

  onMount(() => {
    const onPopState = () => {
      currentRoute = getRouteFromLocation();
    };
    window.addEventListener('popstate', onPopState);
    return () => window.removeEventListener('popstate', onPopState);
  });
</script>

<header class="site-header">
  <div class="header-inner">
    <a class="brand" href={`${basePath}/`} onclick={(e) => navigate('/', e)}>
      <span class="brand-title">REFUGE</span>
      <span class="brand-sub">Portail de crise et centres d'hebergement d'urgence</span>
    </a>

    <nav class="main-nav" aria-label="Navigation principale">
      <a
        href={`${basePath}/`}
        class="nav-btn"
        class:active={currentRoute === '/'}
        onclick={(e) => navigate('/', e)}
      >
        Portail de crise
      </a>

      <a
        href={`${basePath}/alertes`}
        class="nav-btn"
        class:active={currentRoute === '/alertes'}
        onclick={(e) => navigate('/alertes', e)}
      >
        Alertes
      </a>

      {#if utilisateur && (utilisateur.role === 'AGENT' || utilisateur.role === 'ADMIN')}
        <a
          href={`${basePath}/agent`}
          class="nav-btn"
          class:active={currentRoute === '/agent'}
          onclick={(e) => navigate('/agent', e)}
        >
          Espace Agent
        </a>
      {/if}

      {#if utilisateur && utilisateur.role === 'ADMIN'}
        <a
          href={`${basePath}/admin`}
          class="nav-btn"
          class:active={currentRoute === '/admin'}
          onclick={(e) => navigate('/admin', e)}
        >
          Administration
        </a>
      {/if}

      <a
        href={`${basePath}/connexion`}
        class="nav-btn"
        class:active={currentRoute === '/connexion'}
        onclick={(e) => navigate('/connexion', e)}
      >
        {utilisateur ? 'Mon profil' : 'Connexion'}
      </a>
    </nav>
  </div>
</header>

<main class="container">
  {#if currentRoute === '/alertes'}
    <Alertes />
  {:else if currentRoute === '/rgpd'}
    <MentionsRgpd />
  {:else if currentRoute === '/connexion'}
    <Connexion {utilisateur} onAuthChange={handleAuthChange} />
  {:else if currentRoute === '/agent'}
    <Agent {utilisateur} />
  {:else if currentRoute === '/admin'}
    <Admin {utilisateur} />
  {:else}
    <Accueil />
  {/if}
</main>

<footer class="site-footer">
  Projet REFUGE (SAE BUT 2 Informatique, Equipe 20). Acces libre sans creation de compte.
  <a href={`${basePath}/rgpd`} onclick={(e) => navigate('/rgpd', e)}>
    Mentions legales et RGPD
  </a>
</footer>
