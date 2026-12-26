<?php
// Formulaire de contact : validation puis enregistrement dans la table messages
require_once __DIR__ . '/../includes/fonctions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valide()) {
    repondre_json(['succes' => false, 'message' => 'Le formulaire a expiré. Rechargez la page.'], 400);
}

$limites = ['nom' => 120, 'email' => 150, 'sujet' => 200, 'message' => 3000];
$valeurs = [];
$erreurs = [];

foreach ($limites as $nom => $max) {
    $valeurs[$nom] = champ($nom);
    if ($valeurs[$nom] === '') {
        $erreurs[$nom] = 'Ce champ est obligatoire.';
    } elseif (mb_strlen($valeurs[$nom]) > $max) {
        $erreurs[$nom] = "$max caractères maximum.";
    }
}
if (!isset($erreurs['email']) && !filter_var($valeurs['email'], FILTER_VALIDATE_EMAIL)) {
    $erreurs['email'] = 'Adresse e-mail invalide.';
}
if ($erreurs) {
    repondre_json(['succes' => false, 'message' => 'Corrigez les champs indiqués.', 'erreurs' => $erreurs], 422);
}

$req = $pdo->prepare('INSERT INTO messages (nom, email, sujet, message) VALUES (?, ?, ?, ?)');
$req->execute(array_values($valeurs));
repondre_json(['succes' => true, 'message' => 'Message envoyé. La bibliothèque vous répondra par e-mail.']);
