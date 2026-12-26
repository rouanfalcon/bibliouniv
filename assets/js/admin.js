// Tous les boutons de l'administration : <button data-ajax="script.php" ...>
document.addEventListener('click', async (evenement) => {
  const bouton = evenement.target.closest('button[data-ajax]');
  if (!bouton) return;
  const { ajax, donnees, apres, question } = bouton.dataset;
  if (question && !(await confirmer(question, bouton.textContent))) return;

  bouton.disabled = true;
  const json = await envoyer(ajax, JSON.parse(donnees));
  bouton.disabled = false;
  afficherRetour(json);
  document.getElementById('retour').scrollIntoView({ block: 'nearest' });
  if (!json.succes) return;

  const ligne = bouton.closest('[data-ligne]');
  if (apres === 'retirer') {
    ligne.remove();
    return;
  }
  ligne.querySelector('.cellule-statut').textContent = json.statut;
  ligne.classList.remove('ligne-retard', 'message-nouveau');
  if (json.bouton) {
    // Activer / Désactiver : le bouton propose maintenant l'action inverse
    bouton.textContent = json.bouton;
    bouton.dataset.donnees = JSON.stringify(json.donnees);
    bouton.dataset.question = json.question;
    bouton.classList.toggle('bouton-danger', json.danger);
  } else {
    ligne.querySelectorAll('button[data-ajax]').forEach((b) => b.remove());
  }
});

// Aperçu et contrôle de l'image de couverture avant l'envoi
const image = document.getElementById('couverture');
image?.addEventListener('change', () => {
  const fichier = image.files[0];
  const apercu = document.getElementById('apercu');
  const info = document.getElementById('info-couverture');
  let erreur = '';
  if (fichier && !['image/jpeg', 'image/png'].includes(fichier.type)) erreur = 'Choisissez une image JPG ou PNG.';
  else if (fichier && fichier.size > 2 * 1024 * 1024) erreur = "L'image dépasse 2 Mo.";
  info.textContent = erreur;
  if (erreur) image.value = '';
  apercu.hidden = !fichier || erreur !== '';
  if (!apercu.hidden) apercu.src = URL.createObjectURL(fichier);
});
