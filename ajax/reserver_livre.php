<?php
// Réservation d'un livre depuis sa fiche
require_once __DIR__ . '/../includes/fonctions.php';
require_once __DIR__ . '/../includes/emprunts.php';

$utilisateur = exiger_role_ajax('etudiant');
$refus = reserver_livre($pdo, (int) $utilisateur['id'], (int) champ('livre_id'));

if ($refus !== null) {
    repondre_json(['succes' => false, 'message' => $refus], 409);
}
repondre_json(['succes' => true, 'message' => 'Réservation enregistrée. Elle est en attente de validation par la bibliothèque.']);
