<?php
require_once __DIR__ . '/../includes/admin.php';
exiger_role_ajax('admin');

try {
    $req = $pdo->prepare('DELETE FROM categories WHERE id = ?');
    $req->execute([(int) champ('id')]);
} catch (PDOException $ex) {
    if ($ex->getCode() !== '23000') {
        throw $ex;
    }
    repondre_json(['succes' => false, 'message' => "Cette catégorie contient des livres. Changez d'abord leur catégorie."], 409);
}
if ($req->rowCount() === 0) {
    repondre_json(['succes' => false, 'message' => "Cette catégorie n'existe plus."], 404);
}
repondre_json(['succes' => true, 'message' => 'Catégorie supprimée.']);
