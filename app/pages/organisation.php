<?php
if (!defined('SITE41')) { http_response_code(404); exit; }

$admin = a_droit('organigramme');
$par_unite = [];
foreach (lignes(SQL_POSTES . ' ORDER BY p.ordre, p.id') as $p) {
    $par_unite[(int) $p['unite_id']][] = $p;
}
$occupes = $total = 0;
foreach ($par_unite as $l) {
    $total += count($l);
    $occupes += count(array_filter($l, static fn($p) => $p['membre_id'] || $p['personnage_id']));
}
$boite = static function (array $un, string $classe = '') use ($par_unite, $admin): string {
    $postes = $par_unite[(int) $un['id']] ?? [];
    $h = '<div class="box ' . $classe . '"><div class="box-tete"><div><h3>' . h($un['nom']) . '</h3>' . ($un['sous_titre'] !== '' ? '<small>' . h($un['sous_titre']) . '</small>' : '') . '</div>'
        . ($admin ? crayon(url('referentiel', ['t' => 'unites', 'id' => $un['id']]), 'Modifier ' . $un['nom']) : '') . '</div><ul class="wl">';
    foreach ($postes as $p) {
        $x = $p['personnage_id'] ? personnages()[(int) $p['personnage_id']] : null;
        $h .= '<li' . ($p['membre_id'] || $x ? '' : ' class="libre"') . '><span class="g">' . h($p['grade'] ?? '') . '</span><div class="titulaire"><span class="wt">' . h($p['titre']) . '</span>';
        if ($x) {
            $h .= '<span class="perso">' . h(designation_perso($x)) . '</span> ' . pastille('Perso RP', 'rp') . '<span class="joue">' . ($x['joueurs'] ? 'Joué par ' . implode(', ', array_map(static fn($j) => lien_membre($j), $x['joueurs'])) : 'Joueur non renseigné') . '</span>';
        } else {
            $h .= $p['membre_id'] ? lien_membre($p) . ($p['tempo'] ? ' <span class="tempo" title="Poste tenu à titre temporaire">tempo</span>' : '') : '<span class="vacant">Vacant</span>';
        }
        $h .= '</div>' . (peut_affecter($p) ? crayon(url('poste', ['id' => $p['id']]), ($admin ? 'Modifier le poste ' : 'Affecter au poste ') . $p['titre']) : '') . '</li>';
    }
    return $h . (!$postes ? '<li class="vacant">Aucun poste</li>' : '') . '</ul>' . ($admin ? '<a class="mini ajout" href="' . url('poste', ['unite' => $un['id']]) . '">Ajouter un poste</a>' : '') . '</div>';
};
$racines = array_filter(unites(), static fn($x) => !$x['parent_id']);
$enfants = static fn(int $id) => array_filter(unites(), static fn($x) => (int) $x['parent_id'] === $id);

debut('Organisation', 'Titre I · Articles 2 et 3', 'La légion s’organise sur trois niveaux : l’état-major, les compagnies, puis les sections et détachements. ' . $occupes . ' postes pourvus sur ' . $total . '.',
    $admin ? bouton(url('referentiel', ['t' => 'unites', 'id' => 'nouveau']), 'Ajouter une unité') . bouton(url('referentiel', ['t' => 'postes']), 'Tous les postes') : '');
echo '<div class="org">';
foreach ($racines as $un) {
    if ($un['type'] === 'em') {
        echo $boite($un, 'hq');
    }
}
echo '<div class="cols">';
foreach ($racines as $un) {
    if ($un['type'] === 'compagnie') {
        echo '<div class="col"><div class="label">Compagnie</div>', $boite($un, 'cie');
        $s = $enfants((int) $un['id']);
        if ($s) {
            echo '<div class="sub"><div class="label">Sections</div>', implode('', array_map($boite, $s)), '</div>';
        }
        echo '</div>';
    }
}
$autres = array_filter($racines, static fn($x) => !in_array($x['type'], ['em', 'compagnie'], true));
if ($autres) {
    echo '<div class="col direct"><div class="label">Rattachés à l’état-major</div>', implode('', array_map(static fn($x) => $boite($x, 'det'), $autres)), '</div>';
}
echo '</div></div>';
$b = bloc('organisation');
echo '<section class="texte espace"><h2>', h($b['titre']), '</h2>', mettre_en_forme($b['contenu']), a_droit('contenu') ? '<a class="mini" href="' . url('referentiel', ['t' => 'blocs', 'id' => $b['id']]) . '">Modifier</a>' : '', '</section>';
fin();
