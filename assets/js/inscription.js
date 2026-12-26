// Validation du formulaire d'inscription + vérification AJAX (Fetch API)
const form = document.getElementById('form-inscription');

function afficher(nom, texte, ok = false) {
  const info = document.getElementById('info-' + nom);
  info.textContent = texte;
  info.classList.toggle('erreur', !ok);
  info.classList.toggle('succes', ok);
  form.elements[nom].setAttribute('aria-invalid', String(texte !== '' && !ok));
}

// Renvoie le message d'erreur du champ, ou '' s'il est correct
function erreurDe(nom) {
  const valeur = form.elements[nom].value;
  if (valeur.trim() === '') return 'Ce champ est obligatoire.';
  if (nom === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(valeur.trim())) return 'Adresse e-mail invalide.';
  if (nom === 'mot_de_passe' && valeur.length < 8) return '8 caractères minimum.';
  if (nom === 'confirmation' && valeur !== form.elements.mot_de_passe.value) return 'Les mots de passe sont différents.';
  return '';
}

// Demande au serveur si la valeur est libre. Renvoie false seulement si elle est prise.
async function verifierUnicite(nom) {
  const valeur = form.elements[nom].value.trim();
  try {
    const reponse = await fetch(form.dataset.url, {
      method: 'POST',
      body: new URLSearchParams({ csrf: form.elements.csrf.value, champ: nom, valeur }),
    });
    const json = await reponse.json();
    // La réponse est ignorée si l'utilisateur a modifié le champ entre-temps
    if (form.elements[nom].value.trim() !== valeur) return true;
    if (!json.succes) return true;
    afficher(nom, json.message, json.disponible);
    return json.disponible;
  } catch {
    return true; // réseau indisponible : le PHP revérifiera à l'envoi
  }
}

async function verifier(nom) {
  const erreur = erreurDe(nom);
  afficher(nom, erreur);
  if (erreur) return false;
  return nom === 'email' || nom === 'matricule' ? verifierUnicite(nom) : true;
}

const noms = ['nom', 'prenom', 'matricule', 'groupe', 'email', 'mot_de_passe', 'confirmation'];

for (const nom of noms) {
  form.elements[nom].addEventListener('change', () => {
    verifier(nom);
    if (nom === 'mot_de_passe' && form.elements.confirmation.value) verifier('confirmation');
  });
}

form.addEventListener('submit', async (evenement) => {
  evenement.preventDefault();
  const bouton = form.querySelector('button[type="submit"]');
  bouton.disabled = true;
  const resultats = await Promise.all(noms.map(verifier));
  const premier = resultats.indexOf(false);
  if (premier === -1) {
    form.submit(); // n'émet pas l'événement submit : pas de boucle
  } else {
    bouton.disabled = false;
    form.elements[noms[premier]].focus();
  }
});
