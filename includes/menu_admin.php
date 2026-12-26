<?php
$liens = [
    'dashboard.php' => 'Tableau de bord', 'livres.php' => 'Livres', 'categories.php' => 'Catégories',
    'etudiants.php' => 'Étudiants', 'reservations.php' => 'Réservations', 'emprunts.php' => 'Emprunts',
    'messages.php' => 'Messages',
];
$page_active = basename($_SERVER['SCRIPT_NAME']);
$page_active = $page_active === 'livre_form.php' ? 'livres.php' : $page_active;
?>
<nav class="menu-espace" aria-label="Administration">
  <?php foreach ($liens as $fichier => $libelle): ?>
    <a href="<?= $fichier ?>"<?= $page_active === $fichier ? ' aria-current="page"' : '' ?>><?= $libelle ?></a>
  <?php endforeach; ?>
</nav>
<p id="retour" class="alerte" role="status" hidden></p>
<script src="<?= BASE_URL ?>/assets/js/admin.js" defer></script>
