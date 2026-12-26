<?php
// Valide (la réservation devient un emprunt) ou refuse une réservation
require_once __DIR__ . '/../includes/admin.php';
exiger_role_ajax('admin');

$id = (int) champ('id');

if (champ('decision') === 'valider') {
    $refus = valider_reservation($pdo, $id);
    if ($refus !== null) {
        repondre_json(['succes' => false, 'message' => $refus], 409);
    }
    repondre_json(['succes' => true, 'message' => 'Réservation validée. Le livre est emprunté pour ' . DUREE_EMPRUNT . ' jours.', 'statut' => 'Validée']);
}

if (champ('decision') === 'refuser') {
    $req = $pdo->prepare("UPDATE reservations SET statut = 'refusee' WHERE id = ? AND statut = 'en_attente'");
    $req->execute([$id]);
    if ($req->rowCount() === 0) {
        repondre_json(['succes' => false, 'message' => 'Cette réservation a déjà été traitée.'], 409);
    }
    repondre_json(['succes' => true, 'message' => 'Réservation refusée.', 'statut' => 'Refusée']);
}

repondre_json(['succes' => false, 'message' => 'Requête invalide.'], 400);
