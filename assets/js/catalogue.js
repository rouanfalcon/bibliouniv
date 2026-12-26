// Recherche dynamique, filtres et pagination sans rechargement
const filtres = document.getElementById('filtres');
const resultats = document.getElementById('resultats');
const pagination = document.getElementById('pagination');
const total = document.getElementById('total');
let minuterie;
let requete;

async function charger(page = 1) {
  clearTimeout(minuterie);
  requete?.abort(); // annule la recherche précédente si elle n'est pas finie
  requete = new AbortController();

  const parametres = new URLSearchParams(new FormData(filtres));
  for (const [cle, valeur] of [...parametres]) if (!valeur.trim()) parametres.delete(cle);
  if (page > 1) parametres.set('page', page);

  try {
    const reponse = await fetch(`${filtres.dataset.url}?${parametres}`, { signal: requete.signal });
    if (!reponse.ok) throw new Error('Erreur ' + reponse.status);
    const json = await reponse.json();
    // Le HTML reçu est déjà échappé par PHP avec htmlspecialchars()
    resultats.innerHTML = json.cartes;
    pagination.innerHTML = json.pagination;
    total.textContent = json.texte;
    // L'adresse suit les filtres : on peut actualiser ou partager la page
    history.replaceState(null, '', parametres.size ? '?' + parametres : location.pathname);
  } catch (erreur) {
    if (erreur.name !== 'AbortError') total.textContent = 'La recherche a échoué. Réessayez.';
  }
}

// On attend 250 ms après la dernière touche pour ne pas surcharger le serveur
filtres.q.addEventListener('input', () => {
  clearTimeout(minuterie);
  minuterie = setTimeout(charger, 250);
});
filtres.categorie.addEventListener('change', () => charger());
filtres.disponibilite.addEventListener('change', () => charger());
filtres.addEventListener('submit', (evenement) => {
  evenement.preventDefault();
  charger();
});

pagination.addEventListener('click', async (evenement) => {
  const lien = evenement.target.closest('a[data-page]');
  if (!lien) return;
  evenement.preventDefault();
  await charger(Number(lien.dataset.page));
  total.scrollIntoView({ block: 'center' });
});
