const STORAGE_KEY = 'refuge_session_utilisateur';

export function chargerSession() {
  try {
    const brut = sessionStorage.getItem(STORAGE_KEY);
    if (!brut) return null;
    const parsed = JSON.parse(brut);
    if (parsed && parsed.email && parsed.role) {
      return parsed;
    }
    return null;
  } catch {
    return null;
  }
}

export function sauvegarderSession(utilisateur) {
  if (!utilisateur) {
    sessionStorage.removeItem(STORAGE_KEY);
    return;
  }
  sessionStorage.setItem(STORAGE_KEY, JSON.stringify(utilisateur));
}

export function effacerSession() {
  sessionStorage.removeItem(STORAGE_KEY);
}
