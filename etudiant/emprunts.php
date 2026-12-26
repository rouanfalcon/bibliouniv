<?php
require_once __DIR__ . '/../includes/fonctions.php';
require_once __DIR__ . '/../includes/emprunts.php';
$utilisateur = exiger_role('etudiant');
mettre_a_jour_retards($pdo);

$req = $pdo->prepare(
    'SELECT e.date_emprunt, e.date_retour_prevue, e.date_retour_effective, e.statut,
            DATEDIFF(e.date_retour_prevue, CURDATE()) AS jours,
            l.id AS livre_id, l.titre, l.auteur
     FROM emprunts e
     JOIN livres l ON l.id = e.livre_id
     WHERE e.utilisateur_id = ?
     ORDER BY e.date_retour_prevue'
);
$req->execute([$utilisateur['id']]);
$tous = $req->fetchAll();
$en_cours = array_filter($tous, fn($x) => $x['date_retour_effective'] === null);
$termines = array_reverse(array_filter($tous, fn($x) => $x['date_retour_effective'] !== null));

function texte_jours(int $jours): string
{
    $n = abs($jours);
    $s = $n > 1 ? 's' : '';
    if ($jours < 0) {
        return "En retard de $n jour$s";
    }
    return $jours === 0 ? "À rendre aujourd'hui" : "$n jour$s restant$s";
}

$titre = 'Mes emprunts';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/menu_etudiant.php';
?>
<h1>Mes emprunts</h1>
<section>
  <h2>En cours</h2>
  <?php if (!$en_cours): ?>
    <p class="vide">Vous n'avez aucun emprunt en cours.</p>
  <?php else: ?>
    <div class="tableau">
      <table>
        <thead><tr><th>Livre</th><th>Emprunté le</th><th>Retour prévu</th><th>Situation</th></tr></thead>
        <tbody>
          <?php foreach ($en_cours as $x): ?>
            <tr class="<?= $x['jours'] < 0 ? 'ligne-retard' : '' ?>">
              <td><a href="<?= BASE_URL ?>/livre.php?id=<?= (int) $x['livre_id'] ?>"><?= e($x['titre']) ?></a><br><span class="doux"><?= e($x['auteur']) ?></span></td>
              <td><?= date_fr($x['date_emprunt']) ?></td>
              <td><?= date_fr($x['date_retour_prevue']) ?></td>
              <td><?= texte_jours((int) $x['jours']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
<section>
  <h2>Historique</h2>
  <?php if (!$termines): ?>
    <p class="vide">Vos emprunts terminés apparaîtront ici.</p>
  <?php else: ?>
    <div class="tableau">
      <table>
        <thead><tr><th>Livre</th><th>Emprunté le</th><th>Retour prévu</th><th>Rendu le</th></tr></thead>
        <tbody>
          <?php foreach ($termines as $x): ?>
            <tr>
              <td><a href="<?= BASE_URL ?>/livre.php?id=<?= (int) $x['livre_id'] ?>"><?= e($x['titre']) ?></a><br><span class="doux"><?= e($x['auteur']) ?></span></td>
              <td><?= date_fr($x['date_emprunt']) ?></td>
              <td><?= date_fr($x['date_retour_prevue']) ?></td>
              <td><?= date_fr($x['date_retour_effective']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
