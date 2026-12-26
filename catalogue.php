<?php
require_once __DIR__ . '/includes/fonctions.php';
require_once __DIR__ . '/includes/livres.php';

// Premier affichage fait en PHP ; ensuite catalogue.js met la liste à jour en AJAX
$filtres = lire_filtres();
$resultat = rechercher_livres($pdo, $filtres);
$categories = $pdo->query('SELECT id, nom FROM categories ORDER BY nom')->fetchAll();

$titre = 'Catalogue';
require __DIR__ . '/includes/header.php';
?>
<h1>Catalogue</h1>
<form id="filtres" class="filtres" role="search" data-url="<?= BASE_URL ?>/ajax/rechercher_livres.php">
  <div class="champ">
    <label for="q">Rechercher</label>
    <input type="search" id="q" name="q" maxlength="100" value="<?= e($filtres['q']) ?>" placeholder="Titre, auteur ou ISBN" autocomplete="off">
  </div>
  <div class="champ">
    <label for="categorie">Catégorie</label>
    <select id="categorie" name="categorie">
      <option value="">Toutes</option>
      <?php foreach ($categories as $c): ?>
        <option value="<?= (int) $c['id'] ?>"<?= (int) $c['id'] === $filtres['categorie'] ? ' selected' : '' ?>><?= e($c['nom']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="champ">
    <label for="disponibilite">Disponibilité</label>
    <select id="disponibilite" name="disponibilite">
      <?php foreach (['' => 'Tous', 'oui' => 'Disponible', 'non' => 'Indisponible'] as $valeur => $libelle): ?>
        <option value="<?= $valeur ?>"<?= $valeur === $filtres['disponibilite'] ? ' selected' : '' ?>><?= $libelle ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <noscript><button class="bouton" type="submit">Filtrer</button></noscript>
</form>
<p id="total" class="doux" aria-live="polite"><?= texte_total($resultat['total']) ?></p>
<div id="resultats"><?= html_cartes($resultat['livres']) ?></div>
<nav id="pagination" class="pagination" aria-label="Pages du catalogue"><?= html_pagination($filtres, $resultat['page'], $resultat['pages']) ?></nav>
<script src="<?= BASE_URL ?>/assets/js/catalogue.js"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
