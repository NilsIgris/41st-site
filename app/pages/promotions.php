<?php
if (!defined('SITE41')) { http_response_code(404); exit; }

$n = 40;
$page = max(1, (int) param('page'));
$total = (int) valeur('SELECT COUNT(*) FROM {promotions}');
$l = lignes('SELECT p.*, m.matricule, m.nom, m.ancien FROM {promotions} p JOIN {membres} m ON m.id = p.membre_id ORDER BY p.le DESC, p.id DESC LIMIT ' . $n . ' OFFSET ' . (($page - 1) * $n));
$attente = est_grade() ? (int) valeur("SELECT COUNT(*) FROM {propositions} WHERE statut = 'attente'") : 0;
debut('Promotions', 'Historique', 'Les changements de grade, du plus récent au plus ancien.',
    est_grade() ? bouton(url('promouvoir'), 'Promouvoir ou proposer', 'primary') . bouton(url('propositions'), 'Propositions' . ($attente ? ' (' . $attente . ')' : '')) : '');
echo $l ? '<div class="scroll"><table class="cartes"><thead><tr><th>Date</th><th>Membre</th><th>Grade</th><th>Décision</th><th>Motif</th>' . (est_grade() ? '<th></th>' : '') . '</tr></thead><tbody>' : '<p class="vide">Aucune promotion enregistrée.</p>';
foreach ($l as $p) {
    echo '<tr><td class="nb">', h(date_fr($p['le'])), '</td><td>', $p['ancien'] ? h(designation($p)) : lien_membre($p), '</td><td class="grade">', $p['ancien_grade'] !== '' ? h($p['ancien_grade']) . ' → ' : '', h($p['nouveau_grade']), '</td><td>',
        $p['type'] === 'reprise' ? '<span class="muted">Avant l’ouverture du site</span>' : h($p['par_nom']), '</td><td class="petit">', nl2br(h($p['motif'])), '</td>',
        est_grade() ? '<td>' . ($p['type'] === 'promotion' ? '<a class="mini" href="' . url('annonce', ['type' => 'promotion', 'id' => $p['id']]) . '">Annonce</a>' : '') . '</td>' : '', '</tr>';
}
echo $l ? '</tbody></table></div>' : '';
if ($total > $n) {
    echo '<p class="pages">', $page > 1 ? bouton(url('promotions', ['page' => $page - 1]), 'Plus récentes') : '', $page * $n < $total ? bouton(url('promotions', ['page' => $page + 1]), 'Plus anciennes') : '', '</p>';
}
fin();
