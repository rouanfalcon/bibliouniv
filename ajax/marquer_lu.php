<?php
require_once __DIR__ . '/../includes/admin.php';
exiger_role_ajax('admin');

$pdo->prepare('UPDATE messages SET lu = 1 WHERE id = ?')->execute([(int) champ('id')]);
repondre_json(['succes' => true, 'message' => 'Message marqué comme lu.', 'statut' => 'Lu']);
