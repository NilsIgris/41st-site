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
    echo '<section class="groupe"><h2 class="group-title">', h($nom), '</h2><div class="roles">';
    foreach ($liste as $m) {
        $l = $qui[(int) $m['id']] ?? [];
        echo '<article class="role"><h3>', h($m['nom']), '</h3>', mettre_en_forme((string) $m['description']), '<p class="recip">';
        echo $l ? implode(', ', array_map(static fn($x) => ($x['ancien'] ? '<span class="vacant">' . h(designation($x)) . '</span>' : lien_membre($x)) . ($m['classe'] === 'ruban' ? ' ×' . (int) $x['niveau'] : ''), $l)) : '<span class="vacant">Aucun récipiendaire</span>';
        echo '</p>', est_admin() ? '<a class="mini" href="' . url('referentiel', ['t' => 'medailles', 'id' => $m['id']]) . '">Modifier</a>' : '', '</article>';
    }
    echo '</div></section>';
}
fin();
