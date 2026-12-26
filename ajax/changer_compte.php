<?php
// Active ou désactive le compte d'un étudiant
require_once __DIR__ . '/../includes/admin.php';
exiger_role_ajax('admin');

$id = (int) champ('id');
$actif = champ('actif') === '1' ? 1 : 0;

// role = 'etudiant' : un administrateur ne peut pas être désactivé ici
$req = $pdo->prepare("SELECT prenom, nom FROM utilisateurs WHERE id = ? AND role = 'etudiant'");
$req->execute([$id]);
$etudiant = $req->fetch();
if (!$etudiant) {
    repondre_json(['succes' => false, 'message' => 'Étudiant introuvable.'], 404);
}
$pdo->prepare('UPDATE utilisateurs SET actif = ? WHERE id = ?')->execute([$actif, $id]);

$nom = $etudiant['prenom'] . ' ' . $etudiant['nom'];
repondre_json([
    'succes'   => true,
    'message'  => $actif ? "Compte de $nom activé." : "Compte de $nom désactivé.",
    'statut'   => $actif ? 'Actif' : 'Désactivé',
    'bouton'   => $actif ? 'Désactiver' : 'Activer',
    'danger'   => $actif === 1,
    'question' => $actif ? "Désactiver le compte de $nom ? L'étudiant ne pourra plus se connecter." : '',
    'donnees'  => ['id' => $id, 'actif' => $actif ? 0 : 1],
]);
