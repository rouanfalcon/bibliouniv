<?php
require_once __DIR__ . '/includes/fonctions.php';
require_once __DIR__ . '/includes/livres.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$req = $pdo->prepare(
    'SELECT l.*, c.nom AS categorie
     FROM livres l
     JOIN categories c ON c.id = l.categorie_id
     WHERE l.id = ?'
);
$req->execute([$id]);
$livre = $req->fetch();

if (!$livre) {
    http_response_code(404);
}
$titre = $livre ? $livre['titre'] : 'Livre introuvable';
require __DIR__ . '/includes/header.php';
?>
<?php if (!$livre): ?>
  <h1>Livre introuvable</h1>
  <p>Ce livre n'existe pas ou a été retiré. <a href="catalogue.php">Retour au catalogue</a></p>
<?php else: ?>
  <p><a href="catalogue.php">Retour au catalogue</a></p>
  <article class="fiche">
    <?= html_couverture($livre) ?>
    <div>
      <h1><?= e($livre['titre']) ?></h1>
      <p><?= e($livre['auteur']) ?></p>
      <p><?= html_statut($livre) ?></p>
      <p><?= nl2br(e($livre['resume'] ?: 'Aucun résumé pour ce livre.')) ?></p>
      <dl class="details">
        <div><dt>Catégorie</dt><dd><?= e($livre['categorie']) ?></dd></div>
        <div><dt>Éditeur</dt><dd><?= e($livre['editeur'] ?: 'Non renseigné') ?></dd></div>
        <div><dt>Année</dt><dd><?= e((string) ($livre['annee'] ?: 'Non renseignée')) ?></dd></div>
        <div><dt>ISBN</dt><dd><?= e($livre['isbn']) ?></dd></div>
        <div><dt>Exemplaires disponibles</dt><dd><?= (int) $livre['nb_disponibles'] ?> sur <?= (int) $livre['nb_exemplaires'] ?></dd></div>
      </dl>
      <?php if (!$connecte): ?>
        <p><a href="auth/login.php">Connectez-vous</a> pour réserver ce livre.</p>
      <?php elseif ($connecte['role'] === 'etudiant'): ?>
        <p id="retour" class="alerte" role="status" hidden></p>
        <button id="reserver" class="bouton" data-id="<?= (int) $livre['id'] ?>"<?= $livre['nb_disponibles'] > 0 ? '' : ' disabled' ?>>Réserver ce livre</button>
        <script src="<?= BASE_URL ?>/assets/js/etudiant.js"></script>
      <?php endif; ?>
    </div>
  </article>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
