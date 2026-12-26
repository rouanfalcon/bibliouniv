<?php
require_once __DIR__ . '/../includes/admin.php';
exiger_role('admin');
mettre_a_jour_retards($pdo);

$chiffres = $pdo->query(
    "SELECT
       (SELECT COUNT(*) FROM livres) AS livres,
       (SELECT COUNT(*) FROM utilisateurs WHERE role = 'etudiant') AS etudiants,
       (SELECT COUNT(*) FROM emprunts WHERE date_retour_effective IS NULL) AS emprunts,
       (SELECT COUNT(*) FROM emprunts WHERE statut = 'en_retard') AS retards,
       (SELECT COUNT(*) FROM reservations WHERE statut = 'en_attente') AS reservations"
)->fetch();

$categories = $pdo->query(
    'SELECT c.nom, COUNT(e.id) AS total
     FROM categories c
     LEFT JOIN livres l ON l.categorie_id = c.id
     LEFT JOIN emprunts e ON e.livre_id = l.id
     GROUP BY c.id, c.nom
     ORDER BY total DESC, c.nom'
)->fetchAll();

// Les 6 derniers mois, y compris ceux sans emprunt
$par_mois = $pdo->query(
    "SELECT DATE_FORMAT(date_emprunt, '%Y-%m') AS mois, COUNT(*) AS total
     FROM emprunts GROUP BY mois"
)->fetchAll(PDO::FETCH_KEY_PAIR);
$noms_mois = ['', 'Janv.', 'Févr.', 'Mars', 'Avril', 'Mai', 'Juin', 'Juil.', 'Août', 'Sept.', 'Oct.', 'Nov.', 'Déc.'];
$mois = [];
for ($i = 5; $i >= 0; $i--) {
    $d = new DateTime("first day of -$i month");
    $mois[] = ['nom' => $noms_mois[(int) $d->format('n')] . ' ' . $d->format('Y'), 'total' => $par_mois[$d->format('Y-m')] ?? 0];
}

$cartes = [
    ['livres.php', $chiffres['livres'], 'Livres'],
    ['etudiants.php', $chiffres['etudiants'], 'Étudiants'],
    ['emprunts.php', $chiffres['emprunts'], 'Emprunts en cours'],
    ['emprunts.php?vue=retards', $chiffres['retards'], 'Retards'],
    ['reservations.php', $chiffres['reservations'], 'Réservations en attente'],
];

$titre = 'Administration';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/menu_admin.php';
?>
<h1>Tableau de bord</h1>
<ul class="chiffres">
  <?php foreach ($cartes as [$lien, $nombre, $libelle]): ?>
    <li class="<?= $libelle === 'Retards' && $nombre > 0 ? 'chiffre-retard' : '' ?>"><a href="<?= $lien ?>"><strong><?= (int) $nombre ?></strong> <?= $libelle ?></a></li>
  <?php endforeach; ?>
</ul>
<div class="deux-colonnes">
  <section class="carte">
    <h2>Emprunts par mois</h2>
    <div class="graphique"><canvas id="graphique-mois" role="img" aria-label="Nombre d'emprunts pour chacun des 6 derniers mois"></canvas></div>
  </section>
  <section class="carte">
    <h2>Emprunts par catégorie</h2>
    <div class="graphique"><canvas id="graphique-categories" role="img" aria-label="Nombre total d'emprunts par catégorie"></canvas></div>
  </section>
</div>
<script type="application/json" id="donnees-graphiques"><?= json_encode(['mois' => $mois, 'categories' => $categories], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
<script src="<?= BASE_URL ?>/assets/js/chart.umd.js"></script>
<script src="<?= BASE_URL ?>/assets/js/graphiques.js"></script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
