<?php
// Chargé au début de chaque page : session, connexion PDO et fonctions communes
require_once __DIR__ . '/db.php';

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

/** Échappe un texte avant de l'afficher (protection XSS). */
function e(?string $texte): string
{
    return htmlspecialchars($texte ?? '', ENT_QUOTES, 'UTF-8');
}

/** Redirige vers une page du site, puis arrête le script. */
function rediriger(string $chemin): never
{
    header('Location: ' . BASE_URL . $chemin);
    exit;
}

/** Réponse des scripts AJAX : envoie du JSON, puis arrête le script. */
function repondre_json(array $donnees, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($donnees, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Lit un champ texte du formulaire, sans espaces autour. */
function champ(string $nom): string
{
    $valeur = $_POST[$nom] ?? '';
    return is_string($valeur) ? trim($valeur) : '';
}

/** Message affiché une seule fois, sur la page suivante. */
function definir_message(string $type, string $texte): void
{
    $_SESSION['message'] = ['type' => $type, 'texte' => $texte];
}

/** Jeton secret placé dans chaque formulaire (protection CSRF). */
function jeton_csrf(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function csrf_valide(): bool
{
    return hash_equals(jeton_csrf(), champ('csrf'));
}

/**
 * Renvoie l'utilisateur connecté, ou null.
 * On relit la base à chaque page : un compte désactivé perd l'accès aussitôt.
 */
function utilisateur_connecte(): ?array
{
    global $pdo;
    static $utilisateur = false;

    if ($utilisateur === false) {
        $utilisateur = null;
        if (isset($_SESSION['utilisateur_id'])) {
            $req = $pdo->prepare(
                'SELECT id, nom, prenom, matricule, groupe, email, role
                 FROM utilisateurs WHERE id = ? AND actif = 1'
            );
            $req->execute([$_SESSION['utilisateur_id']]);
            $utilisateur = $req->fetch() ?: null;
        }
    }
    return $utilisateur;
}

function page_accueil_role(string $role): string
{
    return $role === 'admin' ? '/admin/dashboard.php' : '/etudiant/dashboard.php';
}

/** À appeler en haut de chaque page protégée : vérifie la session et le rôle. */
function exiger_role(string $role): array
{
    $utilisateur = utilisateur_connecte();
    if ($utilisateur === null) {
        definir_message('erreur', 'Connectez-vous pour accéder à cette page.');
        rediriger('/auth/login.php');
    }
    if ($utilisateur['role'] !== $role) {
        definir_message('erreur', "Vous n'avez pas accès à cette page.");
        rediriger(page_accueil_role($utilisateur['role']));
    }
    return $utilisateur;
}

/** Même contrôle pour les scripts AJAX : répond en JSON au lieu de rediriger. */
function exiger_role_ajax(string $role): array
{
    $utilisateur = utilisateur_connecte();
    if ($utilisateur === null) {
        repondre_json(['succes' => false, 'message' => 'Votre session a expiré. Reconnectez-vous.'], 401);
    }
    if ($utilisateur['role'] !== $role) {
        repondre_json(['succes' => false, 'message' => 'Action non autorisée.'], 403);
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valide()) {
        repondre_json(['succes' => false, 'message' => 'La page a expiré. Rechargez-la.'], 400);
    }
    return $utilisateur;
}

/** Vérifie si un e-mail ou un matricule est déjà utilisé. */
function valeur_existe(string $colonne, string $valeur): bool
{
    global $pdo;
    // Un nom de colonne ne peut pas être un paramètre préparé : liste fermée
    if (!in_array($colonne, ['email', 'matricule'], true)) {
        throw new InvalidArgumentException('Colonne non autorisée');
    }
    $req = $pdo->prepare("SELECT 1 FROM utilisateurs WHERE $colonne = ?");
    $req->execute([$valeur]);
    return (bool) $req->fetchColumn();
}
