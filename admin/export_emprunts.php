<?php
// Bonus : export de tous les emprunts au format CSV (s'ouvre dans Excel)
require_once __DIR__ . '/../includes/admin.php';
exiger_role('admin');
mettre_a_jour_retards($pdo);

$emprunts = $pdo->query(
    "SELECT l.titre, CONCAT(u.prenom, ' ', u.nom) AS etudiant, u.matricule,
            e.date_emprunt, e.date_retour_prevue, e.date_retour_effective, e.statut
     FROM emprunts e
     JOIN livres l ON l.id = e.livre_id
     JOIN utilisateurs u ON u.id = e.utilisateur_id
     ORDER BY e.date_emprunt DESC"
);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="emprunts.csv"');
$sortie = fopen('php://output', 'w');
fwrite($sortie, "\xEF\xBB\xBF"); // pour qu'Excel affiche correctement les accents
fputcsv($sortie, ['Livre', 'Étudiant', 'Matricule', 'Emprunté le', 'Retour prévu', 'Rendu le', 'Statut'], ';', '"', '');
foreach ($emprunts as $ligne) {
    // Une cellule qui commence par = + - @ serait lue comme une formule par Excel
    $cellules = array_map(fn($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : (string) $v, array_values($ligne));
    fputcsv($sortie, $cellules, ';', '"', '');
}
