// Envoi du formulaire de contact en AJAX
const form = document.getElementById('form-contact');
const retour = document.getElementById('retour');
const noms = ['nom', 'email', 'sujet', 'message'];

function afficherErreurs(erreurs) {
  for (const nom of noms) {
    document.getElementById('info-' + nom).textContent = erreurs[nom] ?? '';
    form.elements[nom].setAttribute('aria-invalid', String(nom in erreurs));
  }
  const premier = noms.find((nom) => nom in erreurs);
  if (premier) form.elements[premier].focus();
}

function afficherRetour(texte, succes) {
  retour.textContent = texte;
  retour.className = 'alerte ' + (succes ? 'alerte-succes' : 'alerte-erreur');
  retour.hidden = false;
}

function valider() {
  const erreurs = {};
  for (const nom of noms) {
    if (!form.elements[nom].value.trim()) erreurs[nom] = 'Ce champ est obligatoire.';
  }
  if (!erreurs.email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.elements.email.value.trim())) {
    erreurs.email = 'Adresse e-mail invalide.';
  }
  return erreurs;
}

form.addEventListener('submit', async (evenement) => {
  evenement.preventDefault();
  retour.hidden = true;
  const erreurs = valider();
  afficherErreurs(erreurs);
  if (Object.keys(erreurs).length) return;

  const bouton = form.querySelector('button[type="submit"]');
  bouton.disabled = true;
  try {
    const reponse = await fetch(form.dataset.url, { method: 'POST', body: new FormData(form) });
    const json = await reponse.json();
    afficherRetour(json.message, json.succes);
    if (json.succes) {
      form.elements.sujet.value = '';
      form.elements.message.value = '';
    } else {
      afficherErreurs(json.erreurs ?? {});
    }
  } catch {
    afficherRetour("Le message n'a pas pu être envoyé. Réessayez.", false);
  } finally {
    bouton.disabled = false;
  }
});
