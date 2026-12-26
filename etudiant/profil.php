<?php
require_once __DIR__ . '/../includes/fonctions.php';
$utilisateur = exiger_role('etudiant');

$champs = [
    'nom'    => ['Nom', 'text', 80, 'family-name'],
    'prenom' => ['Prénom', 'text', 80, 'given-name'],
    'groupe' => ['Groupe', 'text', 20, 'off'],
    'email'  => ['E-mail', 'email', 150, 'email'],
];
$champs_mdp = [
    'ancien'       => ['Mot de passe actuel', 'current-password'],
    'nouveau'      => ['Nouveau mot de passe (8 caractères minimum)', 'new-password'],
    'confirmation' => ['Confirmer le nouveau mot de passe', 'new-password'],
];
$valeurs = array_intersect_key($utilisateur, $champs);
$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valide()) {
        $erreurs['general'] = 'Le formulaire a expiré. Réessayez.';
    } elseif (champ('action') === 'infos') {
        foreach ($champs as $nom => [, , $max]) {
            $valeurs[$nom] = champ($nom);
            if ($valeurs[$nom] === '') {
                $erreurs[$nom] = 'Ce champ est obligatoire.';
            } elseif (mb_strlen($valeurs[$nom]) > $max) {
                $erreurs[$nom] = "$max caractères maximum.";
            }
        }
        $valeurs['email'] = strtolower($valeurs['email']);
        if (!isset($erreurs['email'])) {
            if (!filter_var($valeurs['email'], FILTER_VALIDATE_EMAIL)) {
                $erreurs['email'] = 'Adresse e-mail invalide.';
            } elseif ($valeurs['email'] !== $utilisateur['email'] && valeur_existe('email', $valeurs['email'])) {
                $erreurs['email'] = 'Déjà utilisé par un autre compte.';
            }
        }
        if (!$erreurs) {
            $pdo->prepare('UPDATE utilisateurs SET nom = ?, prenom = ?, groupe = ?, email = ? WHERE id = ?')
                ->execute([$valeurs['nom'], $valeurs['prenom'], $valeurs['groupe'], $valeurs['email'], $utilisateur['id']]);
            definir_message('succes', 'Vos informations sont enregistrées.');
            rediriger('/etudiant/profil.php');
        }
    } elseif (champ('action') === 'mot_de_passe') {
        $mdp = [];
        foreach ($champs_mdp as $nom => $_) {
            $mdp[$nom] = is_string($_POST[$nom] ?? null) ? $_POST[$nom] : '';
        }
        $req = $pdo->prepare('SELECT mot_de_passe FROM utilisateurs WHERE id = ?');
        $req->execute([$utilisateur['id']]);

        if (!password_verify($mdp['ancien'], $req->fetchColumn())) {
            $erreurs['ancien'] = 'Mot de passe actuel incorrect.';
        }
        if (mb_strlen($mdp['nouveau']) < 8) {
            $erreurs['nouveau'] = '8 caractères minimum.';
        } elseif (strlen($mdp['nouveau']) > 72) {
            $erreurs['nouveau'] = 'Mot de passe trop long.';
        }
        if ($mdp['confirmation'] !== $mdp['nouveau']) {
            $erreurs['confirmation'] = 'Les mots de passe sont différents.';
        }
        if (!$erreurs) {
            $pdo->prepare('UPDATE utilisateurs SET mot_de_passe = ? WHERE id = ?')
                ->execute([password_hash($mdp['nouveau'], PASSWORD_DEFAULT), $utilisateur['id']]);
            session_regenerate_id(true);
            definir_message('succes', 'Votre mot de passe est modifié.');
            rediriger('/etudiant/profil.php');
        }
    }
}

$titre = 'Mon profil';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/menu_etudiant.php';
?>
<h1>Mon profil</h1>
<?php if (isset($erreurs['general'])): ?>
  <p class="alerte alerte-erreur" role="alert"><?= e($erreurs['general']) ?></p>
<?php endif; ?>
<div class="deux-colonnes">
  <section class="carte">
    <h2>Mes informations</h2>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= jeton_csrf() ?>">
      <input type="hidden" name="action" value="infos">
      <div class="champ">
        <label for="matricule">Matricule (non modifiable)</label>
        <input id="matricule" value="<?= e($utilisateur['matricule']) ?>" disabled>
      </div>
      <?php foreach ($champs as $nom => [$libelle, $type, $max, $auto]): ?>
        <div class="champ">
          <label for="<?= $nom ?>"><?= $libelle ?></label>
          <input type="<?= $type ?>" id="<?= $nom ?>" name="<?= $nom ?>" maxlength="<?= $max ?>" value="<?= e($valeurs[$nom]) ?>" autocomplete="<?= $auto ?>" required>
          <small class="info erreur"><?= e($erreurs[$nom] ?? '') ?></small>
        </div>
      <?php endforeach; ?>
      <button class="bouton bouton-large" type="submit">Enregistrer</button>
    </form>
  </section>
  <section class="carte">
    <h2>Changer mon mot de passe</h2>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= jeton_csrf() ?>">
      <input type="hidden" name="action" value="mot_de_passe">
      <?php foreach ($champs_mdp as $nom => [$libelle, $auto]): ?>
        <div class="champ">
          <label for="<?= $nom ?>"><?= $libelle ?></label>
          <input type="password" id="<?= $nom ?>" name="<?= $nom ?>" autocomplete="<?= $auto ?>"<?= $nom === 'ancien' ? '' : ' minlength="8"' ?> required>
          <small class="info erreur"><?= e($erreurs[$nom] ?? '') ?></small>
        </div>
      <?php endforeach; ?>
      <button class="bouton bouton-large" type="submit">Changer le mot de passe</button>
    </form>
  </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
