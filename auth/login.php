<?php
require_once __DIR__ . '/../includes/fonctions.php';

if ($deja = utilisateur_connecte()) {
    rediriger(page_accueil_role($deja['role']));
}

$erreur = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(champ('email'));
    // Pas de trim() sur un mot de passe : les espaces peuvent être voulus
    $mot_de_passe = is_string($_POST['mot_de_passe'] ?? null) ? $_POST['mot_de_passe'] : '';

    if (!csrf_valide()) {
        $erreur = 'Le formulaire a expiré. Réessayez.';
    } elseif ($email === '' || $mot_de_passe === '') {
        $erreur = 'Saisissez votre e-mail et votre mot de passe.';
    } else {
        $req = $pdo->prepare('SELECT id, mot_de_passe, role, actif FROM utilisateurs WHERE email = ?');
        $req->execute([$email]);
        $compte = $req->fetch();

        if (!$compte || !password_verify($mot_de_passe, $compte['mot_de_passe'])) {
            // Même message dans les deux cas : on ne révèle pas quels e-mails existent
            $erreur = 'E-mail ou mot de passe incorrect.';
        } elseif (!$compte['actif']) {
            $erreur = 'Votre compte est désactivé. Contactez la bibliothèque.';
        } else {
            session_regenerate_id(true); // protection contre la fixation de session
            $_SESSION['utilisateur_id'] = $compte['id'];
            rediriger(page_accueil_role($compte['role']));
        }
    }
}

$titre = 'Connexion';
require __DIR__ . '/../includes/header.php';
?>
<section class="carte carte-etroite">
  <h1>Connexion</h1>
  <?php if ($erreur): ?>
    <p class="alerte alerte-erreur" role="alert"><?= e($erreur) ?></p>
  <?php endif; ?>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= jeton_csrf() ?>">
    <div class="champ">
      <label for="email">E-mail</label>
      <input type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="email" required>
    </div>
    <div class="champ">
      <label for="mot_de_passe">Mot de passe</label>
      <input type="password" id="mot_de_passe" name="mot_de_passe" autocomplete="current-password" required>
    </div>
    <button class="bouton bouton-large" type="submit">Se connecter</button>
  </form>
  <p>Pas encore de compte ? <a href="register.php">Inscrivez-vous</a></p>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
