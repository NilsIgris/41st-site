<?php
if (!defined('SITE41')) { http_response_code(404); exit; }

$off = est_officier();
$f = ['q' => param('q'), 'cat' => param('cat'), 'spe' => param('spe'), 'statut' => param('statut'), 'tri' => param('tri') ?: 'grade'];
$anciens = $f['statut'] === 'Ancien' && $off;
$tous = $anciens ? lignes(SQL_MEMBRES . ' WHERE m.ancien = 1 ORDER BY m.nom') : membres_actuels();
$net = static fn(string $s) => mb_strtolower(preg_replace('/[-.]/', '', $s));
$l = array_values(array_filter($tous, static function ($m) use ($f, $net, $anciens) {
    return ($f['cat'] === '' || $m['categorie'] === $f['cat'])
        && ($f['spe'] === '' || (string) $m['specialite_id'] === $f['spe'])
        && ($f['statut'] === '' || $anciens || statut($m) === $f['statut'])
        && ($f['q'] === '' || strpos($net($m['grade'] . ' ' . $m['matricule'] . ' ' . $m['nom'] . ' ' . $m['specialite'] . ' ' . $m['steam_id'] . ' ' . libelle_postes(postes_de((int) $m['id']))), $net($f['q'])) !== false);
}));
if ($f['tri'] === 'promo') {
    usort($l, static fn($a, $b) => strcmp((string) $b['date_promo'], (string) $a['date_promo']));
} elseif ($f['tri'] === 'nom') {
    usort($l, static fn($a, $b) => strcasecmp($a['nom'] . $a['matricule'], $b['nom'] . $b['matricule']));
} elseif ($f['tri'] === 'spe') {
    $ordre = array_flip(array_keys(specialites()));
    usort($l, static fn($a, $b) => ($ordre[$a['specialite_id']] ?? 999) <=> ($ordre[$b['specialite_id']] ?? 999));
}
debut('Effectif', 'Registre de la légion', count(membres_actuels()) . ' membres au registre.', est_admin() ? bouton(url('membre-edition'), 'Ajouter un membre', 'primary') : '');
$statuts = ['Actif' => 'Actif', 'En absence' => 'En absence', 'Réserve' => 'Réserve'] + ($off ? ['Ancien' => 'Anciens membres'] : []);
echo '<form method="get" class="filtres"><input type="hidden" name="p" value="effectif">',
    '<label class="champ"><span>Rechercher</span><input type="search" name="q" value="', h($f['q']), '" placeholder="Nom, matricule, poste ou Steam ID" data-filtre="registre"></label>',
    choix('cat', 'Catégorie', CATEGORIES, $f['cat'], false, 'Toutes'), choix('spe', 'Spécialité', array_column(specialites(), 'nom', 'id'), $f['spe'], false, 'Toutes'),
    choix('statut', 'Statut', $statuts, $f['statut'], false, 'Tous'), choix('tri', 'Trier par', ['grade' => 'Grade', 'promo' => 'Dernière promotion', 'spe' => 'Spécialité', 'nom' => 'Nom'], $f['tri']),
    '<button class="btn">Appliquer</button></form>';
if (!$l) {
    echo '<p class="vide">Aucun membre ne correspond.</p>';
} else {
    echo '<div class="scroll"><table id="registre" class="registre"><thead><tr><th>Grade</th><th>Membre</th><th>Spécialité</th><th>Poste</th><th>Dernière promo</th><th>Statut</th><th>Autorisations</th><th>Steam ID</th>', $off ? '<th>Suivi</th>' : '', '</tr></thead><tbody>';
    foreach ($l as $m) {
        $auto = array_filter(AUTORISATIONS, static fn($k) => $m[$k], ARRAY_FILTER_USE_KEY);
        $j = jours_depuis($m['date_promo']);
        echo '<tr><td class="grade">', h($m['grade']), '</td><td>', lien_membre($m), '</td><td>', h($m['specialite']), '</td><td>', h(libelle_postes(postes_de((int) $m['id']))) ?: '<span class="vacant">Hors organigramme</span>', '</td>',
            '<td class="nb">', h(date_fr($m['date_promo'])), $off && $j !== null ? '<small>' . $j . ' j</small>' : '', '</td><td>', pastille_statut(statut($m)), '</td><td class="petit">', h(implode(', ', $auto)), '</td><td class="code steam">', implode('<br>', array_map('h', array_filter(preg_split('/\s+-\s+|\s*[,;]\s*/', (string) $m['steam_id'])))), '</td>';
        if ($off) {
            echo '<td class="petit">', $m['blames'] ? pastille(pluriel((int) $m['blames'], 'blâme', 'blâmes'), 'alerte') . ' ' : '', $m['marqueur'] && $m['marqueur'] !== 'RAS' ? h($m['marqueur']) : '', '</td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table></div><p class="vide" id="registre-vide" hidden>Aucun membre ne correspond.</p>';
}
fin();
