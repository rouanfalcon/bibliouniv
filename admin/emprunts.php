<?php
require_once __DIR__ . '/../includes/admin.php';
exiger_role('admin');
mettre_a_jour_retards($pdo);

$vues = [
    'en_cours' => ['En cours', 'e.date_retour_effective IS NULL'],
    'retards'  => ['Retards', "e.statut = 'en_retard'"],
    'rendus'   => ['Rendus', "e.statut = 'rendu'"],
];
$vue = is_string($_GET['vue'] ?? null) && isset($vues[$_GET['vue']]) ? $_GET['vue'] : 'en_cours';
$ordre = $vue === 'rendus' ? 'e.date_retour_effective DESC' : 'e.date_retour_prevue ASC';

// $vues et $ordre sont écrits dans ce fichier : aucune donnée de l'URL n'entre dans la requête
$emprunts = $pdo->query(
    "SELECT e.id, e.date_emprunt, e.date_retour_prevue, e.date_retour_effective, e.statut,
            DATEDIFF(CURDATE(), e.date_retour_prevue) AS jours_retard,
            l.titre, u.nom, u.prenom, u.matricule
     FROM emprunts e
     JOIN livres l ON l.id = e.livre_id
     JOIN utilisateurs u ON u.id = e.utilisateur_id
     WHERE {$vues[$vue][1]}
     ORDER BY $ordre"
)->fetchAll();

$titre = 'Gestion des emprunts';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/menu_admin.php';
?>
<div class="titre-ligne">
  <h1>Emprunts</h1>
  <a class="bouton bouton-secondaire" href="export_emprunts.php">Exporter en CSV</a>
</div>
<nav class="onglets" aria-label="Filtrer les emprunts">
  <?php foreach ($vues as $cle => [$libelle]): ?>
    <a href="?vue=<?= $cle ?>"<?= $cle === $vue ? ' aria-current="page"' : '' ?>><?= $libelle ?></a>
  <?php endforeach; ?>
</nav>
<?php if (!$emprunts): ?>
  <p class="vide">Aucun emprunt dans cette liste.</p>
<?php else: ?>
  <div class="tableau">
    <table>
      <thead><tr><th>Livre</th><th>Étudiant</th><th>Emprunté le</th><th>Retour prévu</th><th>Situation</th><?php if ($vue !== 'rendus'): ?><th>Action</th><?php endif; ?></tr></thead>
      <tbody>
        <?php foreach ($emprunts as $x): $retard = $x['statut'] === 'en_retard'; ?>
          <tr data-ligne class="<?= $retard ? 'ligne-retard' : '' ?>">
            <td><strong><?= e($x['titre']) ?></strong></td>
            <td><?= e($x['prenom'] . ' ' . $x['nom']) ?><br><span class="doux"><?= e($x['matricule']) ?></span></td>
            <td><?= date_fr($x['date_emprunt']) ?></td>
            <td><?= date_fr($x['date_retour_prevue']) ?></td>
            <td class="cellule-statut"><?php
              if ($x['date_retour_effective']) {
                  echo 'Rendu le ' . date_fr($x['date_retour_effective']);
              } elseif ($retard) {
                  echo (int) $x['jours_retard'] . ((int) $x['jours_retard'] > 1 ? ' jours' : ' jour') . ' de retard';
              } else {
                  echo 'En cours';
              } ?></td>
            <?php if ($vue !== 'rendus'): ?>
              <td><?= bouton_ajax('Enregistrer le retour', 'enregistrer_retour.php', ['id' => $x['id']], 'statut', 'Confirmer le retour de « ' . $x['titre'] . ' » par ' . $x['prenom'] . ' ' . $x['nom'] . ' ?') ?></td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
