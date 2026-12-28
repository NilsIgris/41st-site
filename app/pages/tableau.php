<?php
if (!defined('SITE41')) { http_response_code(404); exit; }

exiger(est_officier());

/** Numéros de compte Steam contenus dans un texte, quel que soit leur format. */
$steam = static function (string $s): array {
    $r = [];
    preg_match_all('/\b7656\d{13}\b/', $s, $a);
    foreach ($a[0] as $x) {
        $r[] = (int) $x - 76561197960265728;
    }
    preg_match_all('/STEAM_\d:([01]):(\d+)/i', $s, $b, PREG_SET_ORDER);
    foreach ($b as $x) {
        $r[] = 2 * (int) $x[2] + (int) $x[1];
    }
    return array_values(array_unique($r));
};
$tous = membres_actuels();
$clones = array_filter($tous, static fn($m) => $m['categorie'] !== 'jedi');
$par_statut = array_count_values(array_map('statut', $tous)) + ['Actif' => 0, 'En absence' => 0, 'Réserve' => 0];
$actifs = array_filter($clones, static fn($m) => statut($m) === 'Actif');
$promos30 = (int) valeur("SELECT COUNT(*) FROM {promotions} p JOIN {membres} m ON m.id = p.membre_id WHERE m.ancien = 0 AND p.type IN ('promotion', 'reprise') AND p.le >= ?", [date('Y-m-d', strtotime('-30 days'))]);
$blames = array_filter($tous, static fn($m) => $m['blames'] > 0);
$deco = (int) valeur('SELECT COALESCE(SUM(niveau), 0) FROM {decorations}');

// Alertes : contrôles repris du tableau, plus la cohérence grade / poste.
$alertes = $infos = [];
$noirs = lignes('SELECT * FROM {blacklist}');
$vus_mat = $vus_steam = [];
foreach ($tous as $m) {
    $ids = $steam((string) $m['steam_id']);
    if ($m['matricule'] !== null && isset($vus_mat[$m['matricule']])) {
        $alertes[] = [$m, 'Matricule en double au registre'];
    }
    $vus_mat[$m['matricule'] ?? ''] = $m['matricule'] !== null;
    foreach ($ids as $x) {
        if (isset($vus_steam[$x])) {
            $alertes[] = [$m, 'Même Steam ID que ' . $vus_steam[$x]];
        }
        $vus_steam[$x] = designation($m);
    }
    if (count($ids) > 1) {
        $alertes[] = [$m, 'Les deux formats du Steam ID ne désignent pas le même compte'];
    }
    foreach ($noirs as $n) {
        if (array_intersect($ids, $steam($n['steam64'] . ' ' . $n['steam0'])) || mb_strtolower(trim($n['nom'])) === mb_strtolower(trim($m['matricule'] . ' ' . $m['nom']))) {
            $alertes[] = [$m, 'Présent dans la blacklist (' . $n['nom'] . ')'];
        }
    }
    if ($m['blames'] >= 3) {
        $alertes[] = [$m, $m['blames'] . ' blâmes'];
    }
    $manque = array_keys(array_filter(['grade' => !$m['grade_id'], 'spécialité' => !$m['specialite_id'], 'date de promotion' => !$m['date_promo'], 'Steam ID' => trim((string) $m['steam_id']) === '']));
    if ($manque) {
        $alertes[] = [$m, 'Champs manquants : ' . implode(', ', $manque)];
    }
    $postes = postes_de((int) $m['id']);
    $prevus = array_filter(array_map(static fn($p) => $p['grade_ordre'] !== null ? (int) $p['grade_ordre'] : null, $postes), static fn($x) => $x !== null);
    if ($prevus && $m['grade_ordre'] !== null && (int) $m['grade_ordre'] !== min($prevus)) {
        $prevu = implode(', ', array_unique(array_column($postes, 'grade')));
        $infos[] = [$m, 'Grade ' . $m['grade'] . ((int) $m['grade_ordre'] < min($prevus) ? ' au-dessus' : ' en dessous') . ' de celui prévu pour le poste (' . $prevu . ')'];
    } elseif (!$postes && statut($m) === 'Actif') {
        $infos[] = [$m, 'Hors organigramme'];
    }
}
$attente = (int) valeur("SELECT COUNT(*) FROM {propositions} WHERE statut = 'attente'");

debut('Tableau de bord', 'Officiers', 'Situation au ' . date('d/m/Y') . '. Tout est calculé à partir du registre et de l’organigramme.',
    ($attente ? bouton(url('propositions'), pluriel($attente, 'proposition en attente', 'propositions en attente'), 'primary') : '') . (a_droit('effectif') ? bouton(url('referentiel', ['t' => 'reserves']), 'Gérer la réserve') : ''));
$kpi = [['Clones', count($clones), ''], ['Jedi', count($tous) - count($clones), ''], ['Actifs', $par_statut['Actif'], 'Jedi compris'], ['En absence', $par_statut['En absence'], ''], ['Réserve', $par_statut['Réserve'], ''],
    ['Promotions', $promos30, 'sur 30 jours'], ['Membres blâmés', count($blames), ''], ['Décorations', $deco, 'anciens compris'], ['Alertes', count($alertes), '']];
echo '<dl class="kpi">';
foreach ($kpi as [$t, $n, $s]) {
    echo '<div', $t === 'Alertes' && $n ? ' class="chaud"' : '', '><dt>', h($t), '</dt><dd>', $n, '</dd>', $s ? '<small>' . h($s) . '</small>' : '', '</div>';
}
echo '</dl>';
$bloc = static function (string $titre, string $corps, string $classe = ''): void {
    echo '<section class="panneau ', $classe, '"><h2>', h($titre), '</h2>', $corps, '</section>';
};
echo '<div class="panneaux">';
if ($alertes) {
    $bloc('Alertes à traiter', '<ul class="simple">' . implode('', array_map(static fn($a) => '<li>' . lien_membre($a[0], true) . '<span>' . h($a[1]) . '</span></li>', $alertes)) . '</ul>');
}
$bloc('À vérifier : grade et poste', $infos ? '<ul class="simple">' . implode('', array_map(static fn($a) => '<li>' . lien_membre($a[0], true) . '<span>' . h($a[1]) . '</span></li>', $infos)) . '</ul>' : '<p class="vide">Tous les grades correspondent aux postes.</p>');
$g = array_count_values(array_filter(array_column($tous, 'grade')));
$bloc('Effectif par grade', implode('', array_map(static fn($x) => barre($x['code'], $g[$x['code']] ?? 0, max($g ?: [1])), grades())));
$c = array_count_values(array_filter(array_column($tous, 'categorie')));
$s = array_count_values(array_filter(array_column($tous, 'specialite')));
$bloc('Par catégorie et spécialité', implode('', array_map(static fn($k, $t) => barre($t, $c[$k] ?? 0, max($c ?: [1])), array_keys(CATEGORIES), CATEGORIES)) . '<hr>' . implode('', array_map(static fn($x) => barre($x['nom'], $s[$x['nom']] ?? 0, max($s ?: [1])), specialites())));
$na = count($actifs);
$bloc('Autorisations (clones actifs)', implode('', array_map(static function ($k, $t) use ($actifs, $na) {
    $n = count(array_filter($actifs, static fn($m) => $m[$k]));
    return barre($t . ' (' . ($na ? round(100 * $n / $na) : 0) . ' %)', $n, $na);
}, array_keys(AUTORISATIONS), AUTORISATIONS)));
$mois = [];
$noms = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
for ($i = 5; $i >= 0; $i--) {
    $d = strtotime(date('Y-m-01') . " -$i months");
    $mois[date('Y-m', $d)] = [$noms[(int) date('n', $d) - 1] . ' ' . date('Y', $d), 0];
}
foreach (lignes("SELECT le FROM {promotions} WHERE type IN ('promotion', 'reprise') AND le >= ?", [array_key_first($mois) . '-01']) as $p) {
    $k = substr($p['le'], 0, 7);
    if (isset($mois[$k])) {
        $mois[$k][1]++;
    }
}
$bloc('Promotions par mois', implode('', array_map(static fn($x) => barre($x[0], $x[1], max(1, ...array_column(array_values($mois), 1))), $mois)) . '<p class="muted">Avant la mise en service du site, seule la dernière promotion de chaque membre est connue.</p>');
usort($actifs, static fn($a, $b) => strcmp($a['date_promo'] ?: '9999', $b['date_promo'] ?: '9999'));
$bloc('Plus longue attente de promotion', '<ul class="simple">' . implode('', array_map(static fn($m) => '<li>' . lien_membre($m, true) . '<span>' . ($m['date_promo'] ? jours_depuis($m['date_promo']) . ' jours' : 'date inconnue') . '</span></li>', array_slice(array_filter($actifs, static fn($m) => $m['categorie'] !== 'sup'), 0, 10))) . '</ul>');
$abs = array_filter($tous, static fn($m) => statut($m) !== 'Actif');
$motifs = [];
foreach (lignes('SELECT membre_id, motif FROM {reserves} WHERE en_cours = 1') as $r) {
    $motifs[(int) $r['membre_id']] = $r['motif'];
}
$bloc('Absents et réservistes', $abs ? '<ul class="simple">' . implode('', array_map(static fn($m) => '<li>' . lien_membre($m, true) . '<span>' . pastille_statut(statut($m)) . ' ' . h($motifs[(int) $m['id']] ?? '') . '</span></li>', $abs)) . '</ul>' : '<p class="vide">Personne.</p>');
echo '</div>';
fin();
