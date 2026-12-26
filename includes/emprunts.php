<?php
// Règles métier des réservations et des emprunts

const MAX_ACTIFS = 3; // emprunts non rendus + réservations en attente

function date_fr(string $date): string
{
    return date('d/m/Y', strtotime($date));
}

/** Passe en « en_retard » les emprunts dont la date de retour est dépassée. */
function mettre_a_jour_retards(PDO $pdo): void
{
    $pdo->exec(
        "UPDATE emprunts SET statut = 'en_retard'
         WHERE statut = 'en_cours' AND date_retour_prevue < CURDATE()"
    );
}

/** Nombre d'emprunts non rendus, de retards et de réservations en attente. */
function compteurs_etudiant(PDO $pdo, int $utilisateur_id): array
{
    $req = $pdo->prepare(
        "SELECT
           (SELECT COUNT(*) FROM emprunts
             WHERE utilisateur_id = ? AND date_retour_effective IS NULL) AS emprunts,
           (SELECT COUNT(*) FROM emprunts
             WHERE utilisateur_id = ? AND date_retour_effective IS NULL
               AND date_retour_prevue < CURDATE()) AS retards,
           (SELECT COUNT(*) FROM reservations
             WHERE utilisateur_id = ? AND statut = 'en_attente') AS reservations"
    );
    $req->execute([$utilisateur_id, $utilisateur_id, $utilisateur_id]);
    return array_map('intval', $req->fetch());
}

/** Renvoie la raison du refus, ou null si la réservation est autorisée. */
function refus_reservation(PDO $pdo, int $utilisateur_id, int $livre_id): ?string
{
    $req = $pdo->prepare('SELECT nb_disponibles FROM livres WHERE id = ?');
    $req->execute([$livre_id]);
    $disponibles = $req->fetchColumn();
    if ($disponibles === false) {
        return "Ce livre n'existe pas.";
    }
    if ((int) $disponibles === 0) {
        return 'Aucun exemplaire disponible pour le moment.';
    }

    $compteurs = compteurs_etudiant($pdo, $utilisateur_id);
    if ($compteurs['retards'] > 0) {
        return "Vous avez un livre en retard. Rendez-le avant de réserver.";
    }

    $req = $pdo->prepare(
        "SELECT
           EXISTS(SELECT 1 FROM reservations
                   WHERE utilisateur_id = ? AND livre_id = ? AND statut = 'en_attente') AS reserve,
           EXISTS(SELECT 1 FROM emprunts
                   WHERE utilisateur_id = ? AND livre_id = ? AND date_retour_effective IS NULL) AS emprunte"
    );
    $req->execute([$utilisateur_id, $livre_id, $utilisateur_id, $livre_id]);
    $deja = $req->fetch();
    if ($deja['reserve']) {
        return 'Vous avez déjà réservé ce livre.';
    }
    if ($deja['emprunte']) {
        return 'Vous avez déjà emprunté ce livre.';
    }

    if ($compteurs['emprunts'] + $compteurs['reservations'] >= MAX_ACTIFS) {
        return 'Vous avez atteint la limite de ' . MAX_ACTIFS . ' emprunts et réservations.';
    }
    return null;
}

/** Vérifie les règles puis enregistre la réservation. Renvoie la raison du refus, ou null. */
function reserver_livre(PDO $pdo, int $utilisateur_id, int $livre_id): ?string
{
    $pdo->beginTransaction();
    try {
        // Verrou sur l'étudiant : deux clics simultanés sont traités l'un après l'autre
        $pdo->prepare('SELECT id FROM utilisateurs WHERE id = ? FOR UPDATE')->execute([$utilisateur_id]);

        $refus = refus_reservation($pdo, $utilisateur_id, $livre_id);
        if ($refus === null) {
            $pdo->prepare('INSERT INTO reservations (utilisateur_id, livre_id) VALUES (?, ?)')
                ->execute([$utilisateur_id, $livre_id]);
        }
        $pdo->commit();
        return $refus;
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}
