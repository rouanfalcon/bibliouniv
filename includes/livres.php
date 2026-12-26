<?php
// Fonctions du catalogue, utilisées par les pages ET par le script AJAX

const LIVRES_PAR_PAGE = 9;

/** Lit et nettoie les filtres présents dans l'URL. */
function lire_filtres(): array
{
    $texte = fn(string $cle) => is_string($_GET[$cle] ?? null) ? trim($_GET[$cle]) : '';
    $dispo = $texte('disponibilite');
    return [
        'q'             => mb_substr($texte('q'), 0, 100),
        'categorie'     => max(0, (int) $texte('categorie')),
        'disponibilite' => in_array($dispo, ['oui', 'non'], true) ? $dispo : '',
        'page'          => max(1, (int) $texte('page')),
    ];
}

/** Renvoie les livres de la page demandée, le total et le nombre de pages. */
function rechercher_livres(PDO $pdo, array $filtres): array
{
    $conditions = [];
    $parametres = [];

    if ($filtres['q'] !== '') {
        // % et _ ont un sens spécial dans LIKE : on les neutralise
        $motif = '%' . addcslashes($filtres['q'], '%_\\') . '%';
        $conditions[] = '(l.titre LIKE ? OR l.auteur LIKE ? OR l.isbn LIKE ?)';
        array_push($parametres, $motif, $motif, $motif);
    }
    if ($filtres['categorie'] > 0) {
        $conditions[] = 'l.categorie_id = ?';
        $parametres[] = $filtres['categorie'];
    }
    if ($filtres['disponibilite'] === 'oui') {
        $conditions[] = 'l.nb_disponibles > 0';
    } elseif ($filtres['disponibilite'] === 'non') {
        $conditions[] = 'l.nb_disponibles = 0';
    }
    $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

    $req = $pdo->prepare("SELECT COUNT(*) FROM livres l $where");
    $req->execute($parametres);
    $total = (int) $req->fetchColumn();

    $pages = max(1, (int) ceil($total / LIVRES_PAR_PAGE));
    $page = min($filtres['page'], $pages);
    $debut = ($page - 1) * LIVRES_PAR_PAGE; // entier calculé ici : sans risque dans la requête

    $req = $pdo->prepare(
        "SELECT l.id, l.titre, l.auteur, l.couverture, l.nb_disponibles, l.categorie_id, c.nom AS categorie
         FROM livres l
         JOIN categories c ON c.id = l.categorie_id
         $where
         ORDER BY l.titre, l.id
         LIMIT " . LIVRES_PAR_PAGE . " OFFSET $debut"
    );
    $req->execute($parametres);

    return ['livres' => $req->fetchAll(), 'total' => $total, 'page' => $page, 'pages' => $pages];
}

/** Image de couverture, ou couverture dessinée en CSS si le livre n'a pas d'image. */
function html_couverture(array $livre): string
{
    if (!empty($livre['couverture'])) {
        return '<img class="couverture" src="' . BASE_URL . '/assets/uploads/' . e(rawurlencode($livre['couverture']))
            . '" alt="Couverture de ' . e($livre['titre']) . '" loading="lazy">';
    }
    $teinte = ((int) $livre['categorie_id'] * 67 + 80) % 360; // une couleur par catégorie
    return '<div class="couverture couverture-auto" style="--teinte:' . $teinte . '" aria-hidden="true">'
        . '<span>' . e($livre['titre']) . '</span><small>' . e($livre['auteur']) . '</small></div>';
}

function html_statut(array $livre): string
{
    return $livre['nb_disponibles'] > 0
        ? '<span class="statut statut-oui">Disponible</span>'
        : '<span class="statut statut-non">Indisponible</span>';
}

/** Grille de cartes, identique sur l'accueil et le catalogue. */
function html_cartes(array $livres): string
{
    if (!$livres) {
        return '<p class="vide">Aucun livre ne correspond à votre recherche. Essayez un autre mot ou retirez un filtre.</p>';
    }
    $html = '<ul class="livres">';
    foreach ($livres as $livre) {
        $html .= '<li><a class="livre" href="' . BASE_URL . '/livre.php?id=' . (int) $livre['id'] . '">'
            . html_couverture($livre)
            . '<div class="livre-infos"><h3>' . e($livre['titre']) . '</h3>'
            . '<p>' . e($livre['auteur']) . '</p>'
            . '<p class="doux">' . e($livre['categorie']) . '</p>'
            . html_statut($livre) . '</div></a></li>';
    }
    return $html . '</ul>';
}

function html_pagination(array $filtres, int $page, int $pages): string
{
    if ($pages <= 1) {
        return '';
    }
    $html = '';
    for ($n = 1; $n <= $pages; $n++) {
        $url = '?' . http_build_query(['page' => $n] + array_filter($filtres));
        $actuelle = $n === $page ? ' aria-current="page"' : '';
        $html .= '<a href="' . e($url) . '" data-page="' . $n . '" aria-label="Page ' . $n . '"' . $actuelle . '>' . $n . '</a>';
    }
    return $html;
}

function texte_total(int $total): string
{
    return $total . ($total > 1 ? ' livres trouvés' : ' livre trouvé');
}
