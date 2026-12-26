<?php
require_once __DIR__ . '/../includes/fonctions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valide()) {
    $_SESSION = [];
    session_regenerate_id(true);
    definir_message('succes', 'Vous êtes déconnecté.');
}
rediriger('/index.php');
