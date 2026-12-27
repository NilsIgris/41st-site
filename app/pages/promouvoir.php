<?php
if (!defined('SITE41')) { http_response_code(404); exit; }

exiger(peut_proposer());
$id = param_id('membre');
if (!$id) {
    $possibles = array_filter(membres_actuels(), static fn($m) => grades_superieurs($m) && (!est_moi($m) || est_admin()));
    debut('Promouvoir ou proposer', 'Promotions', 'Choisis le membre. La page suivante indique les grades que tu peux donner toi-même et ceux à proposer.');
    echo '<form method="get" class="formulaire etroit"><input type="hidden" name="p" value="promouvoir">', choix('membre', 'Membre', options_membres($possibles), '', true, 'Choisir'), '<div class="large"><button class="btn primary">Continuer</button></div></form>';
    fin();
    return;
}
$m = membre_ou_erreur($id);
exiger(!$m['ancien'] && (!est_moi($m) || est_admin()));
$direct = $propose = $raisons = [];
foreach (array_reverse(grades_superieurs($m), true) as $gid => $g) {
    $r = refus_promotion($m, $g);
    if ($r === null) {
        $direct[$gid] = $g['code'];
    } else {
        $propose[$gid] = $g['code'];
        $raisons[$r] = true;
    }
}
$erreur = '';
if (est_post()) {
    try {
        $g = grades()[(int) champ_id('grade_id')] ?? null;
        $motif = champ('motif', 1500);
        if (!$g || (!isset($direct[$g['id']]) && !isset($propose[$g['id']]))) {
            throw new ErreurMetier('Choisis un grade dans la liste.');
        }
        if (isset($direct[$g['id']]) && champ('mode') !== 'proposer') {
            if (accord_compagnie_requis() && !champ_case('accord')) {
                throw new ErreurMetier('Confirme l’accord du responsable de compagnie (art. 7).');
            }
            $pid = faire_promotion($m, $g, $motif);
            q("UPDATE {propositions} SET statut = 'validee', decide_nom = ?, decide_le = ? WHERE type = 'promotion' AND membre_id = ? AND grade_id = ? AND statut = 'attente'", [nom_utilisateur(), maintenant(), $id, $g['id']]);
            message('ok', designation($m) . ' est maintenant ' . $g['code'] . '.');
            rediriger(url('annonce', ['type' => 'promotion', 'id' => $pid]));
        }
        if ($motif === '') {
            throw new ErreurMetier('Explique pourquoi tu proposes cette promotion.');
        }
        if (valeur("SELECT id FROM {propositions} WHERE type = 'promotion' AND membre_id = ? AND grade_id = ? AND statut = 'attente'", [$id, $g['id']])) {
            throw new ErreurMetier('Cette promotion est déjà proposée et attend une décision.');
        }
        inserer('propositions', ['type' => 'promotion', 'membre_id' => $id, 'grade_id' => $g['id'], 'motif' => $motif, 'auteur_id' => $u['compte']['id'], 'auteur_nom' => nom_utilisateur(), 'cree_le' => maintenant()]);
        journal('Promotion proposée', designation($m), $m['grade'] . ' → ' . $g['code']);
        message('ok', 'La proposition est envoyée.');
        rediriger(url('propositions'));
    } catch (ErreurMetier $e) {
        $erreur = $e->getMessage();
    }
}
debut('Promotion de ' . designation($m), 'Grade actuel : ' . ($m['grade'] ?: 'aucun'), libelle_postes(postes_de($id)) ?: 'Hors organigramme', bouton(url('membre', ['id' => $id]), 'Voir la fiche'));
if ($erreur !== '') {
    echo '<p class="message erreur" role="alert">', h($erreur), '</p>';
}
if (!$direct && !$propose) {
    echo '<p class="vide">Aucun grade au-dessus du sien dans sa filière.</p>';
    fin();
    return;
}
foreach (array_keys($raisons) as $r) {
    echo '<p class="info">', $direct ? 'Pour certains grades : ' : 'À proposer : ', h($r), '</p>';
}
$plafond = array_filter(array_map(static fn($p) => $p['grade_ordre'] !== null ? (int) $p['grade_ordre'] : null, postes_de($id)), static fn($x) => $x !== null);
if ($direct && est_admin()) {
    echo '<p class="info">', $plafond ? 'Grade prévu pour son poste : ' . h(implode(', ', array_unique(array_column(postes_de($id), 'grade')))) . '. Le dépasser est une dérogation du commandement (art. 17).' : 'Ce membre n’a pas de poste dans l’organigramme.', '</p>';
}
echo '<form method="post" class="formulaire etroit">', champ_jeton(), choix('grade_id', 'Nouveau grade', array_filter(['Tu peux le donner toi-même' => $direct, 'À proposer' => $propose]), champ('grade_id'), true, 'Choisir'),
    zone('motif', $direct ? 'Motif (obligatoire pour une proposition)' : 'Motif', champ('motif', 1500), 4, 1500, !$direct, 'Le motif apparaît dans l’annonce à copier pour Discord.');
if ($direct && accord_compagnie_requis()) {
    echo case_a_cocher('accord', 'J’ai l’accord du responsable de sa compagnie (art. 7)', champ_case('accord'));
}
echo '<div class="large boutons"><button class="btn primary">', $direct ? 'Valider' : 'Envoyer la proposition', '</button>', $direct && !est_admin() ? '<button class="btn" name="mode" value="proposer">Proposer seulement</button>' : '', '</div></form>';
fin();
