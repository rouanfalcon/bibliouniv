<?php
require_once __DIR__ . '/../includes/admin.php';
exiger_role('admin');

$libelles = ['en_attente' => 'En attente', 'validee' => 'Validée', 'refusee' => 'Refusée', 'annulee' => 'Annulée'];
$reservations = $pdo->query(
    "SELECT r.id, r.date_reservation, r.statut, l.titre, l.nb_disponibles, u.nom, u.prenom, u.matricule
     FROM reservations r
     JOIN livres l ON l.id = r.livre_id
     JOIN utilisateurs u ON u.id = r.utilisateur_id
     ORDER BY r.statut = 'en_attente' DESC,
              CASE WHEN r.statut = 'en_attente' THEN r.date_reservation END ASC,
              r.date_reservation DESC
     LIMIT 200"
)->fetchAll();

$titre = 'Gestion des réservations';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/menu_admin.php';
?>
<h1>Réservations</h1>
<?php if (!$reservations): ?>
  <p class="vide">Aucune réservation pour le moment.</p>
<?php else: ?>
  <div class="tableau">
    <table>
      <thead><tr><th>Livre</th><th>Étudiant</th><th>Date</th><th>Disponibles</th><th>Statut</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($reservations as $r): ?>
          <tr data-ligne>
            <td><strong><?= e($r['titre']) ?></strong></td>
            <td><?= e($r['prenom'] . ' ' . $r['nom']) ?><br><span class="doux"><?= e($r['matricule']) ?></span></td>
            <td><?= date_fr($r['date_reservation']) ?></td>
            <td><?= (int) $r['nb_disponibles'] ?></td>
            <td class="cellule-statut"><?= $libelles[$r['statut']] ?></td>
            <td><div class="actions-ligne">
              <?php if ($r['statut'] === 'en_attente'): ?>
                <?= bouton_ajax('Valider', 'traiter_reservation.php', ['id' => $r['id'], 'decision' => 'valider'], 'statut') ?>
                <?= bouton_ajax('Refuser', 'traiter_reservation.php', ['id' => $r['id'], 'decision' => 'refuser'], 'statut', 'Refuser la réservation de « ' . $r['titre'] . ' » ?', 'bouton-danger') ?>
              <?php endif; ?>
            </div></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
