<?php
require_once __DIR__ . '/includes/fonctions.php';

$titre = 'Contact';
require __DIR__ . '/includes/header.php';
$nom_complet = $connecte ? $connecte['prenom'] . ' ' . $connecte['nom'] : '';
?>
<section class="carte">
  <h1>Contacter la bibliothèque</h1>
  <p id="retour" class="alerte" role="status" hidden></p>
  <noscript><p class="alerte alerte-erreur">Activez JavaScript pour envoyer un message.</p></noscript>
  <form id="form-contact" method="post" data-url="<?= BASE_URL ?>/ajax/envoyer_message.php" novalidate>
    <input type="hidden" name="csrf" value="<?= jeton_csrf() ?>">
    <div class="grille">
      <div class="champ">
        <label for="nom">Nom</label>
        <input id="nom" name="nom" maxlength="120" value="<?= e($nom_complet) ?>" autocomplete="name" aria-describedby="info-nom" required>
        <small id="info-nom" class="info erreur"></small>
      </div>
      <div class="champ">
        <label for="email">E-mail</label>
        <input type="email" id="email" name="email" maxlength="150" value="<?= e($connecte['email'] ?? '') ?>" autocomplete="email" aria-describedby="info-email" required>
        <small id="info-email" class="info erreur"></small>
      </div>
      <div class="champ champ-large">
        <label for="sujet">Sujet</label>
        <input id="sujet" name="sujet" maxlength="200" aria-describedby="info-sujet" required>
        <small id="info-sujet" class="info erreur"></small>
      </div>
      <div class="champ champ-large">
        <label for="message">Message</label>
        <textarea id="message" name="message" rows="6" maxlength="3000" aria-describedby="info-message" required></textarea>
        <small id="info-message" class="info erreur"></small>
      </div>
    </div>
    <button class="bouton bouton-large" type="submit">Envoyer le message</button>
  </form>
</section>
<script src="<?= BASE_URL ?>/assets/js/contact.js"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
