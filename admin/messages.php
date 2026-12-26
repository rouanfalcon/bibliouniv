<?php
require_once __DIR__ . '/../includes/admin.php';
exiger_role('admin');

$messages = $pdo->query('SELECT * FROM messages ORDER BY lu, date_envoi DESC')->fetchAll();

$titre = 'Messages';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/menu_admin.php';
?>
<h1>Messages</h1>
<?php if (!$messages): ?>
  <p class="vide">Aucun message reçu.</p>
<?php endif; ?>
<?php foreach ($messages as $m): ?>
  <article class="message<?= $m['lu'] ? '' : ' message-nouveau' ?>" data-ligne>
    <div class="titre-ligne">
      <h2><?= e($m['sujet']) ?></h2>
      <span class="cellule-statut"><?= $m['lu'] ? 'Lu' : 'Non lu' ?></span>
    </div>
    <p class="doux"><?= e($m['nom']) ?> (<a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a>), le <?= date_fr($m['date_envoi']) ?></p>
    <p><?= nl2br(e($m['message'])) ?></p>
    <?php if (!$m['lu']): ?>
      <?= bouton_ajax('Marquer comme lu', 'marquer_lu.php', ['id' => $m['id']], 'statut', '', 'bouton-secondaire') ?>
    <?php endif; ?>
  </article>
<?php endforeach; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
