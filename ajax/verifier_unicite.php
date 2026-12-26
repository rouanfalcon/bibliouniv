<?php
// Appelé en AJAX pendant l'inscription : l'e-mail ou le matricule est-il libre ?
require_once __DIR__ . '/../includes/fonctions.php';
header('Content-Type: application/json; charset=utf-8');

$nom = champ('champ');
$valeur = champ('valeur');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valide()
    || !in_array($nom, ['email', 'matricule'], true) || $valeur === '') {
    http_response_code(400);
    echo json_encode(['succes' => false, 'message' => 'Requête invalide.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$libre = !valeur_existe($nom, $valeur);
echo json_encode([
    'succes' => true,
    'disponible' => $libre,
    'message' => $libre ? 'Disponible' : 'Déjà utilisé par un autre compte.',
], JSON_UNESCAPED_UNICODE);
