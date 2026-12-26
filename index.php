<?php
require_once __DIR__ . '/includes/fonctions.php';
require_once __DIR__ . '/includes/livres.php';

$derniers = $pdo->query(
    'SELECT l.id, l.titre, l.auteur, l.couverture, l.nb_disponibles, l.categorie_id, c.nom AS categorie
     FROM livres l
     JOIN categories c ON c.id = l.categorie_id
     ORDER BY l.date_ajout DESC, l.id DESC
     LIMIT 6'
)->fetchAll();

// Horaires d'exemple : à remplacer par ceux de votre bibliothèque
$horaires = [
    'Dimanche à mercredi' => '8h30 à 17h00',
    'Jeudi'               => '8h30 à 15h00',
    'Vendredi et samedi'  => 'Ouvert',
];

$titre = 'Accueil';
require __DIR__ . '/includes/header.php';
?>
<section class="accueil">
  <div>
    <h1>La bibliothèque de votre faculté, en ligne</h1>
    <p>Vérifiez si un livre est disponible, réservez-le et suivez vos emprunts sans vous déplacer.</p>
    <form class="recherche-accueil" action="catalogue.php" role="search">
      <label class="invisible" for="q">Rechercher un livre</label>
      <input type="search" id="q" name="q" placeholder="Titre, auteur ou ISBN">
      <button class="bouton" type="submit">Rechercher</button>
    </form>
  </div>
  <div class="horaires">
    <h2>Horaires</h2>
    <dl>
      <?php foreach ($horaires as $jours => $heures): ?>
        <div><dt><?= e($jours) ?></dt><dd><?= e($heures) ?></dd></div>
      <?php endforeach; ?>
    </dl>
  </div>
</section>
<section>
  <div class="titre-ligne">
    <h2>Derniers livres ajoutés</h2>
    <a href="catalogue.php">Voir tout le catalogue</a>
  </div>
  <?= html_cartes($derniers) ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
