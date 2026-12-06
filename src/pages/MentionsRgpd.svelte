<script>
  let sectionOuverte = $state('');

  function basculer(id) {
    sectionOuverte = sectionOuverte === id ? '' : id;
  }

  const sections = [
    {
      id: 'objet',
      titre: 'Objet de la plateforme',
      contenu:
        'La plateforme Refuge a pour objet de faciliter la coordination entre les collectivites, les associations et les citoyens lors de situations de crise (catastrophes naturelles, incendies, inondations, vagues de froid). Elle permet de localiser les hebergements d\'urgence, de diffuser des alertes et de centraliser les informations utiles.',
    },
    {
      id: 'responsable',
      titre: 'Responsable du traitement',
      contenu:
        'Le responsable du traitement des donnees est l\'entite gestionnaire de la plateforme Refuge. Pour toute question relative a vos donnees personnelles, vous pouvez nous contacter a l\'adresse indiquee en bas de page.',
    },
    {
      id: 'donnees',
      titre: 'Donnees collectees et finalites',
      contenu: `Les donnees collectees sont strictement limitees a ce qui est necessaire au fonctionnement du service (principe de minimisation, article 5.1.c du RGPD) :

- Geolocalisation : collectee uniquement avec votre consentement explicite, pour afficher les hebergements a proximite. Jamais transmise a des tiers, jamais stockee au-dela de la session.
- Donnees des gestionnaires (associations, collectivites) : nom, prenom, adresse email professionnelle, telephone, pour la gestion des centres d'hebergement.
- Aucun compte citoyen n'est requis pour consulter les hebergements ou les alertes. L'acces citoyen est entierement anonyme.`,
    },
    {
      id: 'base-legale',
      titre: 'Base legale du traitement',
      contenu: `Conformement a l'article 6 du RGPD, les traitements reposent sur :

- Le consentement explicite (article 6.1.a) pour la geolocalisation.
- L'interet legitime (article 6.1.f) pour l'affichage des hebergements et des alertes.
- L'execution d'une mission d'interet public (article 6.1.e) pour la gestion de crise.`,
    },
    {
      id: 'droits',
      titre: 'Vos droits',
      contenu: `Conformement aux articles 15 a 22 du RGPD et a la loi Informatique et Libertes, vous disposez des droits suivants :

- Droit d'acces : obtenir la confirmation que des donnees vous concernant sont traitees et en recevoir une copie.
- Droit de rectification : corriger des donnees inexactes ou incompletes.
- Droit a l'effacement : demander la suppression de vos donnees, sous reserve des obligations legales.
- Droit a la limitation du traitement.
- Droit a la portabilite de vos donnees.
- Droit d'opposition au traitement pour motif legitime.

Pour exercer ces droits, contactez-nous par email. En cas de litige, vous pouvez saisir la CNIL (Commission Nationale de l'Informatique et des Libertes) : www.cnil.fr.`,
    },
    {
      id: 'geolocalisation',
      titre: 'Consentement a la geolocalisation',
      contenu: `La geolocalisation est utilisee uniquement pour afficher les hebergements d'urgence proches de vous. Elle est :

- Soumise a votre consentement explicite prealable (via la boite de dialogue du navigateur).
- Jamais activee par defaut.
- Revocable a tout moment via les parametres de votre navigateur.
- Non stockee sur nos serveurs : la position est utilisee uniquement le temps de la requete.
- Jamais partagee avec des tiers.`,
    },
    {
      id: 'cookies',
      titre: 'Cookies et traceurs',
      contenu:
        'La plateforme n\'utilise aucun cookie publicitaire ni traceur tiers. Seuls des cookies techniques strictement necessaires au fonctionnement du service peuvent etre utilises (maintien de session, preferences d\'affichage). Ils ne necessitent pas de consentement conformement a l\'article 82 de la loi Informatique et Libertes.',
    },
    {
      id: 'securite',
      titre: 'Securite des donnees',
      contenu:
        'Les donnees sont protegees par des mesures techniques et organisationnelles appropriees conformement a l\'article 32 du RGPD : chiffrement des communications (HTTPS), controle d\'acces, journalisation des operations sensibles, sauvegardes regulieres.',
    },
    {
      id: 'conservation',
      titre: 'Duree de conservation',
      contenu:
        'Les donnees des gestionnaires sont conservees pendant la duree de leur activite sur la plateforme, puis supprimees dans un delai de 12 mois apres la cloture du compte. Les donnees de geolocalisation ne sont pas conservees au-dela de la session.',
    },
  ];
</script>

<h1>Mentions legales et politique de confidentialite</h1>
<p class="intro">
  Conformement au Reglement General sur la Protection des Donnees (RGPD - UE 2016/679)
  et a la loi Informatique et Libertes.
</p>

<div class="accordeon" role="list">
  {#each sections as section (section.id)}
    <div class="card accordeon-item" role="listitem">
      <h2>
        <button
          class="accordeon-bouton"
          type="button"
          onclick={() => basculer(section.id)}
          aria-expanded={sectionOuverte === section.id}
          aria-controls="section-{section.id}"
        >
          <span>{section.titre}</span>
          <span class="accordeon-chevron" aria-hidden="true">
            {sectionOuverte === section.id ? '−' : '+'}
          </span>
        </button>
      </h2>

      {#if sectionOuverte === section.id}
        <div
          id="section-{section.id}"
          class="accordeon-contenu"
          role="region"
          aria-label={section.titre}
        >
          {#each section.contenu.split('\n') as paragraphe}
            {#if paragraphe.trim().startsWith('- ')}
              <ul>
                <li>{paragraphe.trim().slice(2)}</li>
              </ul>
            {:else if paragraphe.trim()}
              <p>{paragraphe.trim()}</p>
            {/if}
          {/each}
        </div>
      {/if}
    </div>
  {/each}
</div>

<section class="card contact-card">
  <h2>Contact et reclamation</h2>
  <p>
    Pour exercer vos droits ou poser une question sur vos donnees :
  </p>
  <p class="contact-info">
    Contactez le responsable du traitement par email a l'adresse indiquee par votre collectivite
    ou association gestionnaire.
  </p>
  <p>
    Si vous estimez que vos droits ne sont pas respectes, vous pouvez adresser une reclamation
    a la <strong>CNIL</strong> : <a href="https://www.cnil.fr" target="_blank" rel="noopener noreferrer">www.cnil.fr</a>
  </p>
</section>

<p class="maj">Derniere mise a jour : decembre 2026</p>

<style>
  h1 {
    margin-top: 0;
  }

  .intro {
    color: var(--text-muted);
    margin-top: -0.4rem;
    margin-bottom: 1.25rem;
  }

  /* Accordeon */
  .accordeon {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
    margin-bottom: 1.5rem;
  }

  .accordeon-item h2 {
    margin: 0;
    font-size: 1rem;
  }

  .accordeon-bouton {
    display: flex;
    justify-content: space-between;
    align-items: center;
    width: 100%;
    padding: 0.75rem 1rem;
    background: none;
    border: none;
    font: inherit;
    font-weight: 600;
    color: var(--text);
    cursor: pointer;
    text-align: left;
    border-radius: var(--radius);
  }

  .accordeon-bouton:hover {
    background: var(--surface-alt);
  }

  .accordeon-chevron {
    font-size: 1.3rem;
    font-weight: 400;
    color: var(--text-muted);
    flex-shrink: 0;
    margin-left: 1rem;
  }

  .accordeon-contenu {
    padding: 0 1rem 0.75rem;
  }

  .accordeon-contenu p {
    font-size: 0.95rem;
    line-height: 1.6;
    margin: 0.3rem 0;
  }

  .accordeon-contenu ul {
    margin: 0.2rem 0;
    padding-left: 1.25rem;
  }

  .accordeon-contenu li {
    font-size: 0.95rem;
    line-height: 1.6;
    margin-bottom: 0.15rem;
  }

  /* Contact */
  .contact-card {
    margin-bottom: 1rem;
  }

  .contact-card h2 {
    font-size: 1.05rem;
    margin-top: 0;
    margin-bottom: 0.5rem;
  }

  .contact-card p {
    font-size: 0.95rem;
    line-height: 1.6;
    margin: 0.3rem 0;
  }

  .contact-info {
    padding: 0.6rem 0.9rem;
    background: var(--surface-alt);
    border-radius: var(--radius);
    font-size: 0.92rem;
  }

  .contact-card a {
    color: var(--primary);
    text-decoration: underline;
  }

  .contact-card a:hover {
    color: var(--primary-hover);
  }

  .maj {
    font-size: 0.82rem;
    color: var(--text-muted);
    text-align: center;
    margin-top: 1.5rem;
  }
</style>
