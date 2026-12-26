<?php
// Avant l'inclusion, la page définit $titre
$connecte = utilisateur_connecte();
$message = $_SESSION['message'] ?? null;
unset($_SESSION['message']);
?>
<!DOCTYPE html>
<html lang="fr" data-base="<?= BASE_URL ?>" data-csrf="<?= jeton_csrf() ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titre) ?> | BiblioUniv</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
  <?php if ($connecte): ?><script src="<?= BASE_URL ?>/assets/js/commun.js"></script><?php endif; ?>
</head>
<body>
<header class="entete">
  <div class="conteneur entete-contenu">
    <a class="logo" href="<?= BASE_URL ?>/index.php">BiblioUniv</a>
    <nav aria-label="Navigation principale">
      <a href="<?= BASE_URL ?>/index.php">Accueil</a>
      <a href="<?= BASE_URL ?>/catalogue.php">Catalogue</a>
      <a href="<?= BASE_URL ?>/contact.php">Contact</a>
      <?php if ($connecte): ?>
        <a href="<?= BASE_URL . page_accueil_role($connecte['role']) ?>">Mon espace</a>
        <form action="<?= BASE_URL ?>/auth/logout.php" method="post">
          <input type="hidden" name="csrf" value="<?= jeton_csrf() ?>">
          <button class="lien" type="submit">Déconnexion</button>
        </form>
      <?php else: ?>
        <a href="<?= BASE_URL ?>/auth/login.php">Connexion</a>
        <a class="bouton bouton-clair" href="<?= BASE_URL ?>/auth/register.php">Inscription</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main class="conteneur">
  <?php if ($message): ?>
    <p class="alerte alerte-<?= e($message['type']) ?>" role="status"><?= e($message['texte']) ?></p>
  <?php endif; ?>
