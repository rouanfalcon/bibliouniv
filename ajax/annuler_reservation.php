<?php
// Annulation d'une réservation par l'étudiant
require_once __DIR__ . '/../includes/fonctions.php';

$utilisateur = exiger_role_ajax('etudiant');

// Les conditions garantissent : sa propre réservation, et encore « en attente »
$req = $pdo->prepare(
    "UPDATE reservations SET statut = 'annulee'
     WHERE id = ? AND utilisateur_id = ? AND statut = 'en_attente'"
);
$req->execute([(int) champ('reservation_id'), $utilisateur['id']]);

if ($req->rowCount() === 0) {
    repondre_json(['succes' => false, 'message' => "Cette réservation ne peut plus être annulée."], 409);
}
repondre_json(['succes' => true, 'message' => 'Réservation annulée.']);
