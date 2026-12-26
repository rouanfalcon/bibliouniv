<?php
require_once __DIR__ . '/../includes/fonctions.php';
require_once __DIR__ . '/../includes/emprunts.php';
$utilisateur = exiger_role('etudiant');
mettre_a_jour_retards($pdo);

$compteurs = compteurs_etudiant($pdo, (int) $utilisateur['id']);
$req = $pdo->prepare(
    "SELECT r.id, r.date_reservation, r.statut, l.id AS livre_id, l.titre, l.auteur
     FROM reservations r
     JOIN livres l ON l.id = r.livre_id
     WHERE r.utilisateur_id = ?
     ORDER BY r.statut = 'en_attente' DESC, r.date_reservation DESC
     LIMIT 10"
);
$req->execute([$utilisateur['id']]);
$reservations = $req->fetchAll();
$libelles = ['en_attente' => 'En attente', 'validee' => 'Validée', 'refusee' => 'Refusée', 'annulee' => 'Annulée'];

$titre = 'Espace étudiant';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/menu_etudiant.php';
?>
<h1>Bonjour <?= e($utilisateur['prenom']) ?></h1>
<?php if ($compteurs['retards'] > 0): ?>
  <p class="alerte alerte-erreur" role="alert">
    Vous avez <?= $compteurs['retards'] ?> livre<?= $compteurs['retards'] > 1 ? 's' : '' ?> en retard.
    Vous ne pouvez plus réserver avant le retour. <a href="emprunts.php">Voir mes emprunts</a>
  </p>
<?php endif; ?>
<ul class="chiffres">
  <li><strong><?= $compteurs['emprunts'] ?></strong> Emprunts en cours</li>
  <li><strong id="nb-attente"><?= $compteurs['reservations'] ?></strong> Réservations en attente</li>
  <li class="<?= $compteurs['retards'] ? 'chiffre-retard' : '' ?>"><strong><?= $compteurs['retards'] ?></strong> Retards</li>
</ul>
<section>
  <h2>Mes réservations</h2>
  <p id="retour" class="alerte" role="status" hidden></p>
  <?php if (!$reservations): ?>
    <p class="vide">Vous n'avez encore rien réservé. <a href="<?= BASE_URL ?>/catalogue.php">Parcourir le catalogue</a></p>
  <?php else: ?>
    <div class="tableau">
      <table>
        <thead><tr><th>Livre</th><th>Date</th><th>Statut</th><th><span class="invisible">Action</span></th></tr></thead>
        <tbody>
          <?php foreach ($reservations as $r): ?>
            <tr>
              <td><a href="<?= BASE_URL ?>/livre.php?id=<?= (int) $r['livre_id'] ?>"><?= e($r['titre']) ?></a><br><span class="doux"><?= e($r['auteur']) ?></span></td>
              <td><?= date_fr($r['date_reservation']) ?></td>
              <td class="cellule-statut"><?= $libelles[$r['statut']] ?></td>
              <td>
                <?php if ($r['statut'] === 'en_attente'): ?>
                  <button class="bouton bouton-danger bouton-annuler" data-id="<?= (int) $r['id'] ?>" data-titre="<?= e($r['titre']) ?>">Annuler</button>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
<script src="<?= BASE_URL ?>/assets/js/etudiant.js"></script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
