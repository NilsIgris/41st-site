<?php
if (!defined('SITE41')) { http_response_code(404); exit; }

exiger(peut_proposer());
/** Raison du refus de décision, ou null si l'utilisateur peut trancher. */
$refus = static function (array $p): ?string {
    $m = membre((int) $p['membre_id']);
    if ($p['type'] === 'promotion') {
        return refus_promotion($m, grades()[(int) $p['grade_id']]);
    }
    return refus_medaille($m, medailles()[(int) $p['medaille_id']], decorations_de((int) $p['membre_id']));
};
if (est_post()) {
    $p = ligne("SELECT * FROM {propositions} WHERE id = ? AND statut = 'attente'", [(int) champ_id('proposition')]);
    if (!$p) {
        throw new ErreurMetier('Cette proposition a déjà été traitée.');
    }
    $pid = (int) $p['id'];
    $m = membre((int) $p['membre_id']);
    $quoi = $p['type'] === 'promotion' ? grades()[(int) $p['grade_id']]['code'] : medailles()[(int) $p['medaille_id']]['nom'];
    $action = champ('action');
    if ($action === 'retirer') {
        exiger((int) $p['auteur_id'] === (int) $u['compte']['id'] || est_admin());
        supprimer('propositions', $pid);
        journal('Proposition retirée', designation($m), $quoi);
        message('ok', 'La proposition est retirée.');
        rediriger(url('propositions'));
    }
    // Un administrateur peut toujours clore une proposition devenue sans objet.
    $r = $refus($p);
    if ($action === 'refuser') {
        exiger($r === null || est_admin());
        modifier('propositions', $pid, ['statut' => 'refusee', 'decide_nom' => nom_utilisateur(), 'decide_le' => maintenant(), 'reponse' => champ('reponse', 1000)]);
        journal('Proposition refusée', designation($m), $quoi);
        message('ok', 'La proposition est refusée.');
        rediriger(url('propositions'));
    }
    if ($action === 'valider') {
        if ($r !== null) {
            throw new ErreurMetier($r);
        }
        if ($p['type'] === 'promotion' && accord_compagnie_requis() && !champ_case('accord')) {
            throw new ErreurMetier('Confirme l’accord du responsable de compagnie (art. 7).');
        }
        $cible = transaction(static function () use ($p, $pid, $m) {
            $id = $p['type'] === 'promotion' ? faire_promotion($m, grades()[(int) $p['grade_id']], $p['motif']) : faire_decoration($m, medailles()[(int) $p['medaille_id']], $p['motif']);
            modifier('propositions', $pid, ['statut' => 'validee', 'decide_nom' => nom_utilisateur(), 'decide_le' => maintenant()]);
            return $id;
        });
        message('ok', 'La proposition est validée et appliquée.');
        rediriger(url('annonce', ['type' => $p['type'], 'id' => $cible]));
    }
    rediriger(url('propositions'));
}
$sql = 'SELECT p.*, m.matricule, m.nom, m.ancien, mg.code AS actuel, g.code AS grade_vise, d.nom AS medaille, d.classe, d.icone FROM {propositions} p JOIN {membres} m ON m.id = p.membre_id
    LEFT JOIN {grades} mg ON mg.id = m.grade_id LEFT JOIN {grades} g ON g.id = p.grade_id LEFT JOIN {medailles} d ON d.id = p.medaille_id';
$attente = lignes($sql . " WHERE p.statut = 'attente' ORDER BY p.id DESC");
$closes = lignes($sql . " WHERE p.statut <> 'attente' ORDER BY p.decide_le DESC, p.id DESC LIMIT 60");
debut('Propositions', 'Promotions et médailles', 'Une proposition est tranchée par quelqu’un dont le grade et le poste permettent de l’appliquer.',
    bouton(url('promouvoir'), 'Proposer une promotion', 'primary') . bouton(url('decerner'), 'Proposer une médaille'));
echo '<h2>En attente</h2>', $attente ? '<div class="plist">' : '<p class="vide">Aucune proposition en attente.</p>';
foreach ($attente as $p) {
    $r = $refus($p);
    $moi = (int) $p['auteur_id'] === (int) $u['compte']['id'];
    echo '<article class="proposition"><div class="proposition-visuel">', $p['type'] === 'promotion' ? '<div class="galons"><span>' . h($p['actuel']) . '</span><b>' . h($p['grade_vise']) . '</b></div>' : insigne(['nom' => $p['medaille'], 'classe' => $p['classe'], 'icone' => $p['icone']], 92),
        '</div><div class="proposition-corps"><div class="kicker">', $p['type'] === 'promotion' ? 'Promotion' : 'Médaille', '</div><h3>', h($p['type'] === 'promotion' ? 'Passage de ' . $p['actuel'] . ' à ' . $p['grade_vise'] : $p['medaille']), '</h3><p>Pour ', lien_membre(['grade' => $p['actuel']] + $p, true), '</p>',
        '<blockquote>', nl2br(h($p['motif'])), '</blockquote><p class="muted">Proposé par ', h($p['auteur_nom']), ' le ', h(date_fr($p['cree_le'])), '.</p><div class="boutons">';
    if ($r === null) {
        echo '<form method="post">', champ_jeton(), '<input type="hidden" name="proposition" value="', (int) $p['id'], '"><input type="hidden" name="action" value="valider">',
            $p['type'] === 'promotion' && accord_compagnie_requis() ? case_a_cocher('accord', 'J’ai l’accord du responsable de sa compagnie (art. 7)', false, true) : '', '<button class="btn primary">Valider et appliquer</button></form>';
    } elseif (est_admin()) {
        echo '<p class="info">', h($r), '</p>';
    }
    if ($r === null || est_admin()) {
        echo '<details class="confirmer"><summary class="btn">Refuser</summary><form method="post">', champ_jeton(), '<input type="hidden" name="proposition" value="', (int) $p['id'], '"><input type="hidden" name="action" value="refuser">', zone('reponse', 'Explication pour l’auteur', '', 2, 1000), '<button class="btn danger plein">Refuser</button></form></details>';
    }
    if ($moi) {
        echo '<form method="post">', champ_jeton(), '<input type="hidden" name="proposition" value="', (int) $p['id'], '"><input type="hidden" name="action" value="retirer"><button class="btn">Retirer ma proposition</button></form>';
    }
    echo '</div></div></article>';
}
echo $attente ? '</div>' : '', '<h2 class="espace">Décisions récentes</h2>', $closes ? '<div class="scroll"><table class="cartes"><thead><tr><th>Date</th><th>Membre</th><th>Proposition</th><th>Auteur</th><th>Décision</th></tr></thead><tbody>' : '<p class="vide">Aucune décision pour le moment.</p>';
foreach ($closes as $p) {
    echo '<tr><td class="nb">', h(date_fr($p['decide_le'])), '</td><td>', $p['ancien'] ? h(designation($p)) : lien_membre($p), '</td><td>', h($p['type'] === 'promotion' ? 'Grade ' . $p['grade_vise'] : $p['medaille']), '</td><td>', h($p['auteur_nom']), '</td><td>',
        $p['statut'] === 'validee' ? pastille('Validée', 'ok') : pastille('Refusée', 'alerte'), ' ', h($p['decide_nom']), trim((string) $p['reponse']) !== '' ? '<small>' . nl2br(h($p['reponse'])) . '</small>' : '', '</td></tr>';
}
echo $closes ? '</tbody></table></div>' : '';
fin();
