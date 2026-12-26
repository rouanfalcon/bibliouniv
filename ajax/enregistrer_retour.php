<?php
require_once __DIR__ . '/../includes/admin.php';
exiger_role_ajax('admin');

if (!enregistrer_retour($pdo, (int) champ('id'))) {
    repondre_json(['succes' => false, 'message' => 'Ce retour est déjà enregistré.'], 409);
}
repondre_json(['succes' => true, 'message' => 'Retour enregistré. Le livre est de nouveau disponible.', 'statut' => 'Rendu']);
