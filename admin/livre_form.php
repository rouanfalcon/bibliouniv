<?php
// Ajouter un livre (sans id) ou le modifier (avec ?id=...)
require_once __DIR__ . '/../includes/admin.php';
exiger_role('admin');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$valeurs = ['titre' => '', 'auteur' => '', 'editeur' => '', 'annee' => '', 'isbn' => '', 'resume' => '',
    'nb_exemplaires' => '1', 'categorie_id' => '', 'couverture' => null];

if ($id) {
    $req = $pdo->prepare('SELECT * FROM livres WHERE id = ?');
    $req->execute([$id]);
    $valeurs = $req->fetch();
    if (!$valeurs) {
        definir_message('erreur', "Ce livre n'existe pas.");
        rediriger('/admin/livres.php');
    }
}
$ancienne_image = $valeurs['couverture'];
$categories = $pdo->query('SELECT id, nom FROM categories ORDER BY nom')->fetchAll(PDO::FETCH_KEY_PAIR);
$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (['titre' => 200, 'auteur' => 150, 'editeur' => 120, 'annee' => 4, 'isbn' => 20, 'resume' => 5000, 'nb_exemplaires' => 4, 'categorie_id' => 10] as $nom => $max) {
        $valeurs[$nom] = champ($nom);
        if ($valeurs[$nom] === '' && !in_array($nom, ['editeur', 'annee', 'resume'], true)) {
            $erreurs[$nom] = 'Ce champ est obligatoire.';
        } elseif (mb_strlen($valeurs[$nom]) > $max) {
            $erreurs[$nom] = "$max caractères maximum.";
        }
    }
    $annee_max = (int) date('Y') + 1;
    if ($valeurs['annee'] !== '' && filter_var($valeurs['annee'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1000, 'max_range' => $annee_max]]) === false) {
        $erreurs['annee'] = "Année entre 1000 et $annee_max.";
    }
    if (!isset($erreurs['nb_exemplaires']) && filter_var($valeurs['nb_exemplaires'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
        $erreurs['nb_exemplaires'] = 'Saisissez un nombre entier, 1 au minimum.';
    }
    if (!isset($erreurs['categorie_id']) && !isset($categories[$valeurs['categorie_id']])) {
        $erreurs['categorie_id'] = 'Choisissez une catégorie.';
    }

    $extension = null;
    $fichier = $_FILES['couverture'] ?? null;
    if ($fichier && !is_array($fichier['error']) && $fichier['error'] !== UPLOAD_ERR_NO_FILE) {
        [$extension, $erreur] = verifier_image($fichier);
        if ($erreur) {
            $erreurs['couverture'] = $erreur;
        }
    }
    if (!csrf_valide()) {
        $erreurs = ['general' => "Le formulaire a expiré ou l'image est trop lourde. Réessayez."];
    }

    if (!$erreurs) {
        $nouvelle_image = null;
        $pdo->beginTransaction();
        try {
            // Exemplaires actuellement chez les étudiants
            $pdo->prepare('SELECT id FROM livres WHERE id = ? FOR UPDATE')->execute([$id]);
            $req = $pdo->prepare('SELECT COUNT(*) FROM emprunts WHERE livre_id = ? AND date_retour_effective IS NULL');
            $req->execute([$id]);
            $empruntes = (int) $req->fetchColumn();

            if ((int) $valeurs['nb_exemplaires'] < $empruntes) {
                $erreurs['nb_exemplaires'] = "$empruntes exemplaire(s) sont empruntés : saisissez au moins $empruntes.";
            } elseif ($extension) {
                // Nom aléatoire : évite les doublons et les noms de fichiers dangereux
                $nouvelle_image = bin2hex(random_bytes(12)) . '.' . $extension;
                if (!move_uploaded_file($fichier['tmp_name'], DOSSIER_IMAGES . $nouvelle_image)) {
                    $nouvelle_image = null;
                    $erreurs['couverture'] = "L'image n'a pas pu être enregistrée.";
                }
            }

            if (!$erreurs) {
                $parametres = [
                    $valeurs['titre'], $valeurs['auteur'], $valeurs['editeur'] ?: null, $valeurs['annee'] ?: null,
                    $valeurs['isbn'], $valeurs['resume'] ?: null, $nouvelle_image ?? $ancienne_image,
                    $valeurs['nb_exemplaires'], (int) $valeurs['nb_exemplaires'] - $empruntes, $valeurs['categorie_id'],
                ];
                if ($id) {
                    $sql = 'UPDATE livres SET titre = ?, auteur = ?, editeur = ?, annee = ?, isbn = ?, resume = ?,
                            couverture = ?, nb_exemplaires = ?, nb_disponibles = ?, categorie_id = ? WHERE id = ?';
                    $parametres[] = $id;
                } else {
                    $sql = 'INSERT INTO livres (titre, auteur, editeur, annee, isbn, resume, couverture,
                            nb_exemplaires, nb_disponibles, categorie_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
                }
                $pdo->prepare($sql)->execute($parametres);
                $pdo->commit();
                if ($nouvelle_image) {
                    supprimer_image($ancienne_image);
                }
                definir_message('succes', $id ? 'Livre modifié.' : 'Livre ajouté.');
                rediriger('/admin/livres.php');
            }
            $pdo->rollBack();
        } catch (PDOException $ex) {
            $pdo->rollBack();
            supprimer_image($nouvelle_image);
            if ($ex->getCode() !== '23000') {
                throw $ex;
            }
            $erreurs['isbn'] = 'Un autre livre utilise déjà cet ISBN.';
        }
    }
}

$titre = $id ? 'Modifier un livre' : 'Ajouter un livre';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/menu_admin.php';

$champs = [
    'titre' => ['Titre', 'text', 'required maxlength="200"'],
    'auteur' => ['Auteur', 'text', 'required maxlength="150"'],
    'editeur' => ['Éditeur (facultatif)', 'text', 'maxlength="120"'],
    'annee' => ['Année (facultatif)', 'number', 'min="1000" max="' . (date('Y') + 1) . '"'],
    'isbn' => ['ISBN', 'text', 'required maxlength="20"'],
    'nb_exemplaires' => ["Nombre d'exemplaires", 'number', 'required min="1" max="9999"'],
];
?>
<section class="carte">
  <h1><?= $titre ?></h1>
  <?php if (isset($erreurs['general'])): ?>
    <p class="alerte alerte-erreur" role="alert"><?= e($erreurs['general']) ?></p>
  <?php endif; ?>
  <form method="post" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= jeton_csrf() ?>">
    <div class="grille">
      <?php foreach ($champs as $nom => [$libelle, $type, $attributs]): ?>
        <div class="champ<?= $nom === 'titre' || $nom === 'auteur' ? ' champ-large' : '' ?>">
          <label for="<?= $nom ?>"><?= $libelle ?></label>
          <input type="<?= $type ?>" id="<?= $nom ?>" name="<?= $nom ?>" value="<?= e((string) $valeurs[$nom]) ?>" <?= $attributs ?>>
          <small class="info erreur"><?= e($erreurs[$nom] ?? '') ?></small>
        </div>
      <?php endforeach; ?>
      <div class="champ champ-large">
        <label for="categorie_id">Catégorie</label>
        <select id="categorie_id" name="categorie_id" required>
          <option value="">Choisir…</option>
          <?php foreach ($categories as $cid => $nom): ?>
            <option value="<?= (int) $cid ?>"<?= (string) $cid === (string) $valeurs['categorie_id'] ? ' selected' : '' ?>><?= e($nom) ?></option>
          <?php endforeach; ?>
        </select>
        <small class="info erreur"><?= e($erreurs['categorie_id'] ?? '') ?></small>
      </div>
      <div class="champ champ-large">
        <label for="resume">Résumé (facultatif)</label>
        <textarea id="resume" name="resume" rows="5" maxlength="5000"><?= e($valeurs['resume']) ?></textarea>
      </div>
      <div class="champ champ-large">
        <label for="couverture">Couverture (JPG ou PNG, 2 Mo maximum)</label>
        <?php if ($ancienne_image): ?>
          <p class="doux">Une image existe déjà. Choisissez-en une autre pour la remplacer.</p>
        <?php endif; ?>
        <input type="file" id="couverture" name="couverture" accept="image/jpeg,image/png">
        <small id="info-couverture" class="info erreur"><?= e($erreurs['couverture'] ?? '') ?></small>
        <img id="apercu" class="couverture" alt="Aperçu de la nouvelle couverture"
             <?= $ancienne_image ? 'src="' . BASE_URL . '/assets/uploads/' . e(rawurlencode($ancienne_image)) . '"' : 'hidden' ?>>
      </div>
    </div>
    <div class="actions">
      <a class="bouton bouton-secondaire" href="livres.php">Retour</a>
      <button class="bouton" type="submit">Enregistrer</button>
    </div>
  </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
