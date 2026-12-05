<script>
  import Accueil from './pages/Accueil.svelte';

  const basePath = (import.meta.env.BASE_URL || '/').replace(/\/$/, '');
</script>

<header class="site-header">
  <div class="header-inner">
    <a class="brand" href={`${basePath}/`}>
      <span class="brand-title">REFUGE</span>
      <span class="brand-sub">Portail de crise et centres d'hebergement d'urgence</span>
    </a>
  </div>
</header>

<main class="container">
  <Accueil />
</main>

<footer class="site-footer">
  Projet REFUGE (SAE BUT 2 Informatique, Equipe 20). Acces libre sans creation de compte. Donnees
  minimisees conformement au RGPD.
</footer>
