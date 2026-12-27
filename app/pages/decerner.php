<?php
if (!defined('SITE41')) { http_response_code(404); exit; }

exiger(peut_proposer());
$id = param_id('membre');
if (!$id) {
    $possibles = array_filter(membres_actuels(), static fn($m) => !est_moi($m) || est_admin());
    debut('Décerner ou proposer', 'Médailles', 'Choisis le membre. La page suivante indique les médailles que tu peux donner toi-même et celles à proposer.');
    echo '<form method="get" class="formulaire etroit"><input type="hidden" name="p" value="decerner">', choix('membre', 'Membre', options_membres($possibles), '', true, 'Choisir'), '<div class="large"><button class="btn primary">Continuer</button></div></form>';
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
    $nom = $med['nom'] . ($med['classe'] === 'ruban' ? ' (' . $niveau . ($niveau > 1 ? 'e' : 'er') . ' ruban)' : ($med['classe'] === 'jedi' ? ' (prestige)' : ' (' . $med['classe'] . ($med['classe'] === '1' ? 're' : 'e') . ' classe)'));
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
debut('Médaille pour ' . designation($m), 'Distinctions', 'Selon les articles 5 à 13 : 3e classe pour un chef de section, 2e et 3e pour les officiers de compagnie, 1re classe pour l’état-major. Les 3e et 4e rubans sont réservés au commandement.', bouton(url('membre', ['id' => $id]), 'Voir la fiche'));
if ($erreur !== '') {
    echo '<p class="message erreur" role="alert">', h($erreur), '</p>';
}
if (!$direct && !$propose) {
    echo '<p class="vide">Ce membre a déjà toutes les médailles.</p>';
} else {
    echo '<form method="post" class="formulaire etroit">', champ_jeton(), choix('medaille_id', 'Médaille', array_filter(['Tu peux la décerner toi-même' => $direct, 'À proposer' => $propose]), champ('medaille_id'), true, 'Choisir'),
        zone('motif', $direct ? 'Motif (obligatoire pour une proposition)' : 'Motif', champ('motif', 1500), 4, 1500, !$direct, 'Le motif apparaît dans l’annonce à copier pour Discord.'),
        '<div class="large"><button class="btn primary">', $direct ? 'Valider' : 'Envoyer la proposition', '</button></div></form>';
}
fin();
