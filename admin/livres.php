<?php
require_once __DIR__ . '/../includes/admin.php';
exiger_role('admin');

$q = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$motif = '%' . addcslashes($q, '%_\\') . '%';
$req = $pdo->prepare(
    'SELECT l.id, l.titre, l.auteur, l.isbn, l.nb_exemplaires, l.nb_disponibles, c.nom AS categorie
     FROM livres l
     JOIN categories c ON c.id = l.categorie_id
     WHERE l.titre LIKE ? OR l.auteur LIKE ? OR l.isbn LIKE ?
     ORDER BY l.titre'
);
$req->execute([$motif, $motif, $motif]);
$livres = $req->fetchAll();

$titre = 'Gestion des livres';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/menu_admin.php';
?>
<div class="titre-ligne">
  <h1>Livres</h1>
  <a class="bouton" href="livre_form.php">Ajouter un livre</a>
</div>
<form class="recherche-liste" role="search">
  <label class="invisible" for="q">Rechercher un livre</label>
  <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Titre, auteur ou ISBN">
  <button class="bouton bouton-secondaire" type="submit">Rechercher</button>
</form>
<?php if (!$livres): ?>
  <p class="vide">Aucun livre trouvé.</p>
<?php else: ?>
  <div class="tableau">
    <table>
      <thead><tr><th>Livre</th><th>Catégorie</th><th>ISBN</th><th>Disponibles</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($livres as $l): ?>
          <tr data-ligne>
            <td><strong><?= e($l['titre']) ?></strong><br><span class="doux"><?= e($l['auteur']) ?></span></td>
            <td><?= e($l['categorie']) ?></td>
            <td><?= e($l['isbn']) ?></td>
            <td><?= (int) $l['nb_disponibles'] ?> sur <?= (int) $l['nb_exemplaires'] ?></td>
            <td><div class="actions-ligne">
              <a class="bouton bouton-secondaire" href="livre_form.php?id=<?= (int) $l['id'] ?>">Modifier</a>
              <?= bouton_ajax('Supprimer', 'supprimer_livre.php', ['id' => $l['id']], 'retirer', 'Supprimer définitivement « ' . $l['titre'] . ' » ?', 'bouton-danger') ?>
            </div></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
