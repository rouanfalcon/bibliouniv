// Fonctions partagées par les pages connectées

// Envoie des données en AJAX avec le jeton CSRF, et renvoie le JSON du serveur
async function envoyer(script, donnees) {
  const racine = document.documentElement.dataset;
  try {
    const reponse = await fetch(`${racine.base}/ajax/${script}`, {
      method: 'POST',
      body: new URLSearchParams({ ...donnees, csrf: racine.csrf }),
    });
    return await reponse.json();
  } catch {
    return { succes: false, message: 'Le serveur ne répond pas. Réessayez.' };
  }
}

// Affiche un message dans la zone #retour de la page
function afficherRetour(json) {
  const zone = document.getElementById('retour');
  zone.textContent = json.message;
  zone.className = 'alerte ' + (json.succes ? 'alerte-succes' : 'alerte-erreur');
  zone.hidden = false;
}

// Fenêtre de confirmation : renvoie true si l'utilisateur confirme
function confirmer(question, action) {
  const fenetre = document.createElement('dialog');
  fenetre.innerHTML = `<form method="dialog"><p></p><div class="actions">
    <button class="bouton bouton-secondaire" value="non">Retour</button>
    <button class="bouton bouton-danger" value="oui"></button></div></form>`;
  fenetre.querySelector('p').textContent = question; // textContent : aucun HTML interprété
  fenetre.querySelector('[value="oui"]').textContent = action;
  document.body.append(fenetre);
  fenetre.showModal();
  return new Promise((resoudre) => {
    fenetre.addEventListener('close', () => {
      resoudre(fenetre.returnValue === 'oui');
      fenetre.remove();
    });
  });
}
