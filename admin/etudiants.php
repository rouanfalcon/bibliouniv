<?php
require_once __DIR__ . '/../includes/admin.php';
exiger_role('admin');

$q = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$motif = '%' . addcslashes($q, '%_\\') . '%';
$req = $pdo->prepare(
    "SELECT u.id, u.nom, u.prenom, u.matricule, u.groupe, u.email, u.actif, COUNT(e.id) AS emprunts
     FROM utilisateurs u
     LEFT JOIN emprunts e ON e.utilisateur_id = u.id AND e.date_retour_effective IS NULL
     WHERE u.role = 'etudiant'
       AND (CONCAT(u.prenom, ' ', u.nom) LIKE ? OR CONCAT(u.nom, ' ', u.prenom) LIKE ? OR u.matricule LIKE ? OR u.email LIKE ?)
     GROUP BY u.id
     ORDER BY u.nom, u.prenom"
);
$req->execute([$motif, $motif, $motif, $motif]);
$etudiants = $req->fetchAll();

$titre = 'Gestion des étudiants';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/menu_admin.php';
?>
<h1>Étudiants</h1>
<form class="recherche-liste" role="search">
  <label class="invisible" for="q">Rechercher un étudiant</label>
  <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Nom, matricule ou e-mail">
  <button class="bouton bouton-secondaire" type="submit">Rechercher</button>
</form>
<?php if (!$etudiants): ?>
  <p class="vide">Aucun étudiant trouvé.</p>
<?php else: ?>
  <div class="tableau">
    <table>
      <thead><tr><th>Étudiant</th><th>Matricule</th><th>Groupe</th><th>Emprunts en cours</th><th>Compte</th><th>Action</th></tr></thead>
      <tbody>
        <?php foreach ($etudiants as $x): $nom = $x['prenom'] . ' ' . $x['nom']; ?>
          <tr data-ligne>
            <td><strong><?= e($nom) ?></strong><br><span class="doux"><?= e($x['email']) ?></span></td>
            <td><?= e($x['matricule']) ?></td>
            <td><?= e($x['groupe']) ?></td>
            <td><?= (int) $x['emprunts'] ?></td>
            <td class="cellule-statut"><?= $x['actif'] ? 'Actif' : 'Désactivé' ?></td>
            <td><?= $x['actif']
                ? bouton_ajax('Désactiver', 'changer_compte.php', ['id' => $x['id'], 'actif' => 0], 'statut', "Désactiver le compte de $nom ? L'étudiant ne pourra plus se connecter.", 'bouton-danger')
                : bouton_ajax('Activer', 'changer_compte.php', ['id' => $x['id'], 'actif' => 1], 'statut') ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
