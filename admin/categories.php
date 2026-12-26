<?php
require_once __DIR__ . '/../includes/admin.php';
exiger_role('admin');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$valeurs = ['nom' => '', 'description' => ''];
$erreur = '';

if ($id) {
    $req = $pdo->prepare('SELECT nom, description FROM categories WHERE id = ?');
    $req->execute([$id]);
    $valeurs = $req->fetch();
    if (!$valeurs) {
        definir_message('erreur', "Cette catégorie n'existe pas.");
        rediriger('/admin/categories.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $valeurs = ['nom' => champ('nom'), 'description' => champ('description')];
    if (!csrf_valide()) {
        $erreur = 'Le formulaire a expiré. Réessayez.';
    } elseif ($valeurs['nom'] === '' || mb_strlen($valeurs['nom']) > 100) {
        $erreur = 'Saisissez un nom de 100 caractères maximum.';
    } elseif (mb_strlen($valeurs['description']) > 1000) {
        $erreur = 'La description est limitée à 1000 caractères.';
    } else {
        try {
            if ($id) {
                $pdo->prepare('UPDATE categories SET nom = ?, description = ? WHERE id = ?')
                    ->execute([$valeurs['nom'], $valeurs['description'] ?: null, $id]);
            } else {
                $pdo->prepare('INSERT INTO categories (nom, description) VALUES (?, ?)')
                    ->execute([$valeurs['nom'], $valeurs['description'] ?: null]);
            }
            definir_message('succes', $id ? 'Catégorie modifiée.' : 'Catégorie ajoutée.');
            rediriger('/admin/categories.php');
        } catch (PDOException $ex) {
            if ($ex->getCode() !== '23000') {
                throw $ex;
            }
            $erreur = 'Cette catégorie existe déjà.';
        }
    }
}

$categories = $pdo->query(
    'SELECT c.id, c.nom, c.description, COUNT(l.id) AS nb_livres
     FROM categories c
     LEFT JOIN livres l ON l.categorie_id = c.id
     GROUP BY c.id, c.nom, c.description
     ORDER BY c.nom'
)->fetchAll();

$titre = 'Gestion des catégories';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/menu_admin.php';
?>
<h1>Catégories</h1>
<div class="liste-et-formulaire">
  <div class="tableau">
    <table>
      <thead><tr><th>Catégorie</th><th>Livres</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($categories as $c): ?>
          <tr data-ligne>
            <td><strong><?= e($c['nom']) ?></strong><br><span class="doux"><?= e($c['description']) ?></span></td>
            <td><?= (int) $c['nb_livres'] ?></td>
            <td><div class="actions-ligne">
              <a class="bouton bouton-secondaire" href="?id=<?= (int) $c['id'] ?>">Modifier</a>
              <?= bouton_ajax('Supprimer', 'supprimer_categorie.php', ['id' => $c['id']], 'retirer', 'Supprimer la catégorie « ' . $c['nom'] . ' » ?', 'bouton-danger') ?>
            </div></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <section class="carte">
    <h2><?= $id ? 'Modifier la catégorie' : 'Ajouter une catégorie' ?></h2>
    <?php if ($erreur): ?><p class="alerte alerte-erreur" role="alert"><?= e($erreur) ?></p><?php endif; ?>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= jeton_csrf() ?>">
      <div class="champ">
        <label for="nom">Nom</label>
        <input id="nom" name="nom" maxlength="100" value="<?= e($valeurs['nom']) ?>" required>
      </div>
      <div class="champ">
        <label for="description">Description (facultatif)</label>
        <textarea id="description" name="description" rows="3" maxlength="1000"><?= e($valeurs['description']) ?></textarea>
      </div>
      <div class="actions">
        <?php if ($id): ?><a class="bouton bouton-secondaire" href="categories.php">Retour</a><?php endif; ?>
        <button class="bouton" type="submit">Enregistrer</button>
      </div>
    </form>
  </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
