<?php
if (!defined('SITE41')) { http_response_code(404); exit; }

$qui = [];
foreach (lignes('SELECT d.medaille_id, d.niveau, m.id, m.matricule, m.nom, m.ancien, g.code AS grade FROM {decorations} d JOIN {membres} m ON m.id = d.membre_id LEFT JOIN {grades} g ON g.id = m.grade_id
    ORDER BY m.ancien, d.niveau DESC, g.ordre, m.nom') as $l) {
    $qui[(int) $l['medaille_id']][] = $l;
}
$total = (int) valeur('SELECT COALESCE(SUM(niveau), 0) FROM {decorations}');
debut('Médailles', 'Distinctions', 'Les ' . count(medailles()) . ' médailles de la légion et leurs récipiendaires. ' . $total . ' décorations décernées, anciens compris.',
    (est_grade() ? bouton(url('decerner'), 'Décerner ou proposer', 'primary') : '') . (est_admin() ? bouton(url('referentiel', ['t' => 'medailles', 'id' => 'nouveau']), 'Ajouter une médaille') : ''));
foreach (CLASSES as $c => $nom) {
    $liste = array_filter(medailles(), static fn($m) => $m['classe'] === (string) $c);
    if (!$liste) {
        continue;
    }
    echo '<section class="groupe"><h2 class="group-title">', h($nom), '</h2><div class="medailles">';
    foreach ($liste as $m) {
        $l = $qui[(int) $m['id']] ?? [];
        $presents = array_filter($l, static fn($x) => !$x['ancien']);
        $partis = array_filter($l, static fn($x) => $x['ancien']);
        echo '<article class="medaille"><div class="medaille-insigne">', insigne($m, 96), '</div><div class="medaille-titre"><h3>', h($m['nom']), '</h3>',
            mettre_en_forme((string) $m['description']), '<p class="muted">', $presents ? pluriel(count($presents), 'membre décoré', 'membres décorés') : 'Personne pour le moment', '</p></div><div class="medaille-qui">';
        if ($presents) {
            echo '<div class="etiquettes">';
            foreach ($presents as $x) {
                echo etiquette_membre($x, $m['classe'] === 'ruban' ? '<span class="niveau" title="' . pluriel((int) $x['niveau'], 'ruban', 'rubans') . '">×' . (int) $x['niveau'] . '</span>' : '');
            }
            echo '</div>';
        }
        if ($partis) {
            echo '<p class="partis">Anciens membres : ', h(implode(', ', array_map(static fn($x) => designation($x) . ($m['classe'] === 'ruban' ? ' ×' . (int) $x['niveau'] : ''), $partis))), '</p>';
        }
        echo '</div>', est_admin() ? crayon(url('referentiel', ['t' => 'medailles', 'id' => $m['id']]), 'Modifier ' . $m['nom']) : '', '</article>';
    }
    echo '</div></section>';
}
fin();
