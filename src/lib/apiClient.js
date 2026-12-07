const basePath = (import.meta.env.BASE_URL || '/').replace(/\/$/, '');

let csrfTokenCache = '';

export function setCsrfToken(token) {
  csrfTokenCache = token || '';
}

export function buildApiUrl(route, params = {}) {
  const query = new URLSearchParams({ route });
  Object.entries(params).forEach(([k, v]) => {
    if (v !== undefined && v !== null && v !== '') {
      query.set(k, String(v));
    }
  });
  return `${basePath}/api/index.php?${query.toString()}`;
}

async function ensureCsrfToken() {
  if (csrfTokenCache) return csrfTokenCache;
  const res = await fetch(buildApiUrl('auth/csrf'), {
    credentials: 'include',
    headers: { Accept: 'application/json' },
  });
  if (!res.ok) {
    throw new Error('API_INDISPONIBLE');
  }
  const payload = await res.json();
  if (payload && payload.csrf) {
    csrfTokenCache = payload.csrf;
  }
  return csrfTokenCache;
}

/**
 * Envoie une requete JSON vers l'API PHP REFUGE en gerant les cookies de session
 * et l'en-tete X-CSRF-Token sur les methodes d'ecriture.
 */
export async function apiRequest(route, { method = 'GET', params = {}, body = null } = {}) {
  const headers = { Accept: 'application/json' };

  if (method !== 'GET' && method !== 'HEAD') {
    const token = await ensureCsrfToken();
    if (token) {
      headers['X-CSRF-Token'] = token;
    }
    if (body !== null) {
      headers['Content-Type'] = 'application/json';
    }
  }

  let response;
  try {
    response = await fetch(buildApiUrl(route, params), {
      method,
      credentials: 'include',
      headers,
      body: body !== null ? JSON.stringify(body) : undefined,
    });
  } catch {
    const err = new Error('Serveur API inaccessible.');
    err.network = true;
    throw err;
  }

  let payload = null;
  try {
    payload = await response.json();
  } catch {
    const err = new Error('Reponse API invalide.');
    err.network = true;
    throw err;
  }

  if (payload && payload.csrf) {
    csrfTokenCache = payload.csrf;
  }

  if (!response.ok) {
    const err = new Error(payload?.message || `Erreur HTTP ${response.status}`);
    err.status = response.status;
    err.erreurs = payload?.erreurs || null;
    throw err;
  }

  return payload;
}
