<?php
// Recherche dynamique : appelé pendant la saisie dans le catalogue
require_once __DIR__ . '/../includes/fonctions.php';
require_once __DIR__ . '/../includes/livres.php';

$filtres = lire_filtres();
$resultat = rechercher_livres($pdo, $filtres);

repondre_json([
    'succes'     => true,
    'total'      => $resultat['total'],
    'page'       => $resultat['page'],
    'texte'      => texte_total($resultat['total']),
    'cartes'     => html_cartes($resultat['livres']),
    'pagination' => html_pagination($filtres, $resultat['page'], $resultat['pages']),
]);
