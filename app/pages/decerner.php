<?php
if (!defined('SITE41')) { http_response_code(404); exit; }

exiger(peut_proposer());
$id = param_id('membre');
if (!$id) {
    $possibles = array_filter(membres_actuels(), static fn($m) => !est_moi($m) || est_admin());
    debut('À qui donner une médaille ?', 'Médailles', 'Choisis le membre. Tu verras ensuite les médailles que tu peux décerner toi-même et celles à proposer.', bouton(url('medailles'), 'Retour'));
    choisir_membre('decerner', $possibles);
    fin();
    return;
}
$m = membre_ou_erreur($id);
exiger(!$m['ancien'] && (!est_moi($m) || est_admin()));
$deja = decorations_de($id);
$direct = $propose = [];
foreach (medailles() as $mid => $med) {
    $niveau = (int) ($deja[$mid]['niveau'] ?? 0) + 1;
    if ($niveau > ($med['classe'] === 'ruban' ? RUBAN_MAX : 1)) {
        continue;
    }
    $nom = $med['classe'] === 'ruban' ? $niveau . ($niveau > 1 ? 'e' : 'er') . ' ruban' : ($med['classe'] === 'jedi' ? 'Prestige' : $med['classe'] . ($med['classe'] === '1' ? 're' : 'e') . ' classe');
    if (refus_medaille($m, $med, $deja) === null) {
        $direct[$mid] = $nom;
    } else {
        $propose[$mid] = $nom;
    }
}
$erreur = '';
if (est_post()) {
    try {
        $med = medailles()[(int) champ_id('medaille_id')] ?? null;
        $motif = champ('motif', 1500);
        if (!$med || (!isset($direct[$med['id']]) && !isset($propose[$med['id']]))) {
            throw new ErreurMetier('Choisis une médaille dans la liste.');
        }
        if (isset($direct[$med['id']])) {
            $did = faire_decoration($m, $med, $motif);
            q("UPDATE {propositions} SET statut = 'validee', decide_nom = ?, decide_le = ? WHERE type = 'medaille' AND membre_id = ? AND medaille_id = ? AND statut = 'attente'", [nom_utilisateur(), maintenant(), $id, $med['id']]);
            message('ok', $med['nom'] . ' : décernée à ' . designation($m) . '.');
            rediriger(url('annonce', ['type' => 'medaille', 'id' => $did]));
        }
        if ($motif === '') {
            throw new ErreurMetier('Explique pourquoi tu proposes cette médaille.');
        }
        if (valeur("SELECT id FROM {propositions} WHERE type = 'medaille' AND membre_id = ? AND medaille_id = ? AND statut = 'attente'", [$id, $med['id']])) {
            throw new ErreurMetier('Cette médaille est déjà proposée et attend une décision.');
        }
        inserer('propositions', ['type' => 'medaille', 'membre_id' => $id, 'medaille_id' => $med['id'], 'motif' => $motif, 'auteur_id' => $u['compte']['id'], 'auteur_nom' => nom_utilisateur(), 'cree_le' => maintenant()]);
        journal('Médaille proposée', designation($m), $med['nom']);
        message('ok', 'La proposition est envoyée.');
        rediriger(url('propositions'));
    } catch (ErreurMetier $e) {
        $erreur = $e->getMessage();
    }
}
debut($direct ? 'Décerner une médaille' : 'Proposer une médaille', 'Médailles', '', bouton(url('decerner'), 'Changer de membre') . bouton(url('membre', ['id' => $id]), 'Voir la fiche'));
if ($erreur !== '') {
    echo '<p class="message erreur" role="alert">', h($erreur), '</p>';
}
if (!$direct && !$propose) {
    echo '<p class="vide">', h(designation($m)), ' a déjà toutes les médailles.</p>';
    fin();
    return;
}
$choisie = champ('medaille_id');
$groupe = static function (string $titre, string $aide, array $l, string $mode) use ($choisie): void {
    if (!$l) {
        return;
    }
    echo '<fieldset class="choix-medaille"><legend>', h($titre), '</legend><p class="muted">', h($aide), '</p><div class="grille-medailles">';
    foreach ($l as $mid => $detail) {
        $med = medailles()[$mid];
        echo '<label class="option"><input type="radio" name="medaille_id" value="', (int) $mid, '" data-mode="', $mode, '" data-nom="', h($med['nom']), '"', (string) $mid === $choisie ? ' checked' : '', ' required>', insigne($med, 68), '<span><strong>', h($med['nom']), '</strong><small>', h($detail), '</small></span></label>';
    }
    echo '</div></fieldset>';
};
echo '<form method="post" class="remise">', champ_jeton(), '<div class="remise-choix">';
$groupe('Tu peux la décerner toi-même', 'La médaille est remise dès la validation.', $direct, 'direct');
$groupe('À proposer', 'Ton poste ne permet pas de la décerner (art. 5 à 13). Ta proposition sera tranchée par un responsable.', $propose, 'proposer');
echo '</div><aside class="remise-resume"><div class="kicker">Pour</div><h2>', h(designation($m, true)), '</h2><p class="muted">', h(libelle_postes(postes_de($id)) ?: 'Hors organigramme'), '</p>';
if ($deja) {
    echo '<div class="deja"><span class="wt">Déjà reçues (', count($deja), ')</span><div class="petits-insignes">';
    foreach ($deja as $d) {
        echo '<span title="', h($d['nom'] . ($d['classe'] === 'ruban' ? ' ×' . $d['niveau'] : '')), '">', insigne($d, 34, true), '</span>';
    }
    echo '</div></div>';
}
echo '<p class="selection" data-selection hidden></p>',
    zone('motif', $direct && $propose ? 'Motif (obligatoire pour une proposition)' : ($direct ? 'Motif (facultatif)' : 'Motif'), champ('motif', 1500), 5, 1500, !$direct, 'Le motif apparaît dans l’annonce à copier pour Discord.'),
    '<button class="btn primary" data-envoi data-direct="Décerner la médaille" data-proposer="Envoyer la proposition">', $direct && $propose ? 'Valider' : ($direct ? 'Décerner la médaille' : 'Envoyer la proposition'), '</button></aside></form>';
fin();
