<?php
require_once __DIR__ . '/../includes/fonctions.php';

if ($deja = utilisateur_connecte()) {
    rediriger(page_accueil_role($deja['role']));
}

$champs = [
    'nom'       => ['Nom', 'text', 80, 'family-name'],
    'prenom'    => ['Prénom', 'text', 80, 'given-name'],
    'matricule' => ['Matricule', 'text', 30, 'off'],
    'groupe'    => ['Groupe', 'text', 20, 'off'],
    'email'     => ['E-mail', 'email', 150, 'email'],
];
$valeurs = array_fill_keys(array_keys($champs), '');
$erreurs = [];

// Validation côté serveur : le JavaScript peut être désactivé ou contourné
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($champs as $nom => [$libelle, , $max]) {
        $valeurs[$nom] = champ($nom);
        if ($valeurs[$nom] === '') {
            $erreurs[$nom] = 'Ce champ est obligatoire.';
        } elseif (mb_strlen($valeurs[$nom]) > $max) {
            $erreurs[$nom] = "$max caractères maximum.";
        }
    }
    $valeurs['email'] = strtolower($valeurs['email']);
    $mdp = is_string($_POST['mot_de_passe'] ?? null) ? $_POST['mot_de_passe'] : '';
    $confirmation = is_string($_POST['confirmation'] ?? null) ? $_POST['confirmation'] : '';

    if (!isset($erreurs['email']) && !filter_var($valeurs['email'], FILTER_VALIDATE_EMAIL)) {
        $erreurs['email'] = 'Adresse e-mail invalide.';
    }
    if (mb_strlen($mdp) < 8) {
        $erreurs['mot_de_passe'] = '8 caractères minimum.';
    } elseif (strlen($mdp) > 72) {
        $erreurs['mot_de_passe'] = 'Mot de passe trop long.'; // limite de bcrypt
    }
    if ($confirmation !== $mdp) {
        $erreurs['confirmation'] = 'Les mots de passe sont différents.';
    }
    foreach (['email', 'matricule'] as $nom) {
        if (!isset($erreurs[$nom]) && valeur_existe($nom, $valeurs[$nom])) {
            $erreurs[$nom] = 'Déjà utilisé par un autre compte.';
        }
    }
    if (!csrf_valide()) {
        $erreurs['general'] = 'Le formulaire a expiré. Réessayez.';
    }

    if (!$erreurs) {
        try {
            // Le rôle est fixé ici : il ne vient jamais du formulaire
            $req = $pdo->prepare(
                "INSERT INTO utilisateurs (nom, prenom, matricule, groupe, email, mot_de_passe, role)
                 VALUES (?, ?, ?, ?, ?, ?, 'etudiant')"
            );
            $req->execute([...array_values($valeurs), password_hash($mdp, PASSWORD_DEFAULT)]);
            definir_message('succes', 'Compte créé. Vous pouvez vous connecter.');
            rediriger('/auth/login.php');
        } catch (PDOException $ex) {
            if ($ex->getCode() !== '23000') {
                throw $ex;
            }
            // Deux inscriptions identiques au même instant : la clé UNIQUE bloque
            $erreurs['general'] = 'Cet e-mail ou ce matricule est déjà utilisé.';
        }
    }
}

$titre = 'Inscription';
require __DIR__ . '/../includes/header.php';
?>
<section class="carte">
  <h1>Créer un compte étudiant</h1>
  <?php if (isset($erreurs['general'])): ?>
    <p class="alerte alerte-erreur" role="alert"><?= e($erreurs['general']) ?></p>
  <?php endif; ?>
  <form method="post" id="form-inscription" data-url="<?= BASE_URL ?>/ajax/verifier_unicite.php" novalidate>
    <input type="hidden" name="csrf" value="<?= jeton_csrf() ?>">
    <div class="grille">
      <?php foreach ($champs as $nom => [$libelle, $type, $max, $auto]): ?>
        <div class="champ<?= $nom === 'email' ? ' champ-large' : '' ?>">
          <label for="<?= $nom ?>"><?= $libelle ?></label>
          <input type="<?= $type ?>" id="<?= $nom ?>" name="<?= $nom ?>" maxlength="<?= $max ?>"
                 value="<?= e($valeurs[$nom]) ?>" autocomplete="<?= $auto ?>"
                 aria-describedby="info-<?= $nom ?>" required>
          <small id="info-<?= $nom ?>" class="info erreur" aria-live="polite"><?= e($erreurs[$nom] ?? '') ?></small>
        </div>
      <?php endforeach; ?>
      <?php foreach (['mot_de_passe' => 'Mot de passe (8 caractères minimum)', 'confirmation' => 'Confirmer le mot de passe'] as $nom => $libelle): ?>
        <div class="champ">
          <label for="<?= $nom ?>"><?= $libelle ?></label>
          <input type="password" id="<?= $nom ?>" name="<?= $nom ?>" autocomplete="new-password"
                 aria-describedby="info-<?= $nom ?>" required>
          <small id="info-<?= $nom ?>" class="info erreur" aria-live="polite"><?= e($erreurs[$nom] ?? '') ?></small>
        </div>
      <?php endforeach; ?>
    </div>
    <button class="bouton bouton-large" type="submit">Créer mon compte</button>
  </form>
  <p>Déjà inscrit ? <a href="login.php">Connectez-vous</a></p>
</section>
<script src="<?= BASE_URL ?>/assets/js/inscription.js"></script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
