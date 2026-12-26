<nav class="menu-espace" aria-label="Espace étudiant">
  <?php foreach (['dashboard.php' => 'Tableau de bord', 'emprunts.php' => 'Mes emprunts', 'profil.php' => 'Mon profil'] as $fichier => $libelle): ?>
    <a href="<?= $fichier ?>"<?= basename($_SERVER['SCRIPT_NAME']) === $fichier ? ' aria-current="page"' : '' ?>><?= $libelle ?></a>
  <?php endforeach; ?>
</nav>
