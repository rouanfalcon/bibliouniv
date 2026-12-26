<?php
require_once __DIR__ . '/../includes/admin.php';
exiger_role_ajax('admin');

$id = (int) champ('id');
$req = $pdo->prepare('SELECT couverture FROM livres WHERE id = ?');
$req->execute([$id]);
$image = $req->fetchColumn();

try {
    $req = $pdo->prepare('DELETE FROM livres WHERE id = ?');
    $req->execute([$id]);
} catch (PDOException $ex) {
    if ($ex->getCode() !== '23000') {
        throw $ex;
    }
    // Clé étrangère RESTRICT : le livre a des réservations ou des emprunts
    repondre_json(['succes' => false, 'message' => "Ce livre a déjà été réservé ou emprunté. Il est conservé pour garder l'historique."], 409);
}
if ($req->rowCount() === 0) {
    repondre_json(['succes' => false, 'message' => "Ce livre n'existe plus."], 404);
}
supprimer_image($image ?: null);
repondre_json(['succes' => true, 'message' => 'Livre supprimé.']);
