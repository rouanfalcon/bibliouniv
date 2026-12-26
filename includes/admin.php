<?php
// Fonctions de l'espace administrateur
require_once __DIR__ . '/fonctions.php';
require_once __DIR__ . '/emprunts.php';

const DUREE_EMPRUNT = 14;               // jours
const TAILLE_MAX_IMAGE = 2 * 1024 * 1024; // 2 Mo
const DOSSIER_IMAGES = __DIR__ . '/../assets/uploads/';

/**
 * Bouton géré par admin.js : appelle ajax/$script avec $donnees.
 * $apres : « retirer » la ligne, ou mettre à jour le « statut ».
 */
function bouton_ajax(string $texte, string $script, array $donnees, string $apres, string $question = '', string $classe = ''): string
{
    return '<button type="button" class="bouton ' . e($classe) . '" data-ajax="' . e($script) . '"'
        . ' data-donnees="' . e(json_encode($donnees)) . '" data-apres="' . e($apres) . '"'
        . ' data-question="' . e($question) . '">' . e($texte) . '</button>';
}

/** Valide une réservation : elle devient un emprunt. Renvoie la raison du refus, ou null. */
function valider_reservation(PDO $pdo, int $reservation_id): ?string
{
    $pdo->beginTransaction();
    try {
        $req = $pdo->prepare("SELECT utilisateur_id, livre_id FROM reservations WHERE id = ? AND statut = 'en_attente' FOR UPDATE");
        $req->execute([$reservation_id]);
        $reservation = $req->fetch();
        if (!$reservation) {
            $pdo->rollBack();
            return 'Cette réservation a déjà été traitée.';
        }

        // La condition nb_disponibles > 0 empêche le stock de devenir négatif
        $req = $pdo->prepare('UPDATE livres SET nb_disponibles = nb_disponibles - 1 WHERE id = ? AND nb_disponibles > 0');
        $req->execute([$reservation['livre_id']]);
        if ($req->rowCount() === 0) {
            $pdo->rollBack();
            return "Aucun exemplaire disponible. Attendez un retour ou refusez la réservation.";
        }

        $pdo->prepare("UPDATE reservations SET statut = 'validee' WHERE id = ?")->execute([$reservation_id]);
        $pdo->prepare(
            'INSERT INTO emprunts (utilisateur_id, livre_id, date_emprunt, date_retour_prevue)
             VALUES (?, ?, CURDATE(), CURDATE() + INTERVAL ' . DUREE_EMPRUNT . ' DAY)'
        )->execute([$reservation['utilisateur_id'], $reservation['livre_id']]);

        $pdo->commit();
        return null;
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}

/** Enregistre le retour d'un livre. Renvoie false si l'emprunt est déjà terminé. */
function enregistrer_retour(PDO $pdo, int $emprunt_id): bool
{
    $pdo->beginTransaction();
    try {
        $req = $pdo->prepare('SELECT livre_id FROM emprunts WHERE id = ? AND date_retour_effective IS NULL FOR UPDATE');
        $req->execute([$emprunt_id]);
        $livre_id = $req->fetchColumn();
        if ($livre_id === false) {
            $pdo->rollBack();
            return false;
        }
        $pdo->prepare("UPDATE emprunts SET date_retour_effective = CURDATE(), statut = 'rendu' WHERE id = ?")->execute([$emprunt_id]);
        $pdo->prepare('UPDATE livres SET nb_disponibles = nb_disponibles + 1 WHERE id = ?')->execute([$livre_id]);
        $pdo->commit();
        return true;
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}

/** Vérifie l'image envoyée. Renvoie [extension, erreur]. */
function verifier_image(array $fichier): array
{
    if (in_array($fichier['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $fichier['size'] > TAILLE_MAX_IMAGE) {
        return [null, "L'image dépasse 2 Mo."];
    }
    if ($fichier['error'] !== UPLOAD_ERR_OK) {
        return [null, "L'envoi de l'image a échoué. Réessayez."];
    }
    // On lit le contenu réel : le nom et le type envoyés par le navigateur peuvent être faux
    $infos = @getimagesize($fichier['tmp_name']);
    $extension = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png'][$infos[2] ?? 0] ?? null;
    return $extension ? [$extension, null] : [null, 'Choisissez une image JPG ou PNG.'];
}

function supprimer_image(?string $nom): void
{
    if ($nom && is_file(DOSSIER_IMAGES . basename($nom))) {
        unlink(DOSSIER_IMAGES . basename($nom));
    }
}
