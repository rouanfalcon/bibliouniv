// Réserver un livre (fiche) et annuler une réservation (tableau de bord)

document.getElementById('reserver')?.addEventListener('click', async (evenement) => {
  const bouton = evenement.currentTarget;
  bouton.disabled = true;
  const json = await envoyer('reserver_livre.php', { livre_id: bouton.dataset.id });
  afficherRetour(json);
  if (json.succes) bouton.textContent = 'Réservé';
  else bouton.disabled = false;
});

for (const bouton of document.querySelectorAll('.bouton-annuler')) {
  bouton.addEventListener('click', async () => {
    if (!(await confirmer(`Annuler la réservation de « ${bouton.dataset.titre} » ?`, 'Annuler la réservation'))) return;
    bouton.disabled = true;
    const json = await envoyer('annuler_reservation.php', { reservation_id: bouton.dataset.id });
    afficherRetour(json);
    if (json.succes) {
      bouton.closest('tr').querySelector('.cellule-statut').textContent = 'Annulée';
      bouton.remove();
      const compteur = document.getElementById('nb-attente');
      compteur.textContent = Number(compteur.textContent) - 1;
    } else {
      bouton.disabled = false;
    }
  });
}
