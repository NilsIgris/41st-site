<?php
if (!defined('SITE41')) { http_response_code(404); exit; }

$m = membre_ou_erreur(param_id());
$off = est_officier();
$sensible = $off || est_moi($m);
exiger(!$m['ancien'] || $off);
if (est_post()) {
    exiger(est_admin());
    $d = ligne('SELECT d.*, x.nom FROM {decorations} d JOIN {medailles} x ON x.id = d.medaille_id WHERE d.id = ? AND d.membre_id = ?', [champ_id('decoration'), $m['id']]);
    if ($d) {
        transaction(static function () use ($d, $m) {
            if ((int) $d['niveau'] > 1) {
                modifier('decorations', (int) $d['id'], ['niveau' => (int) $d['niveau'] - 1]);
            } else {
                supprimer('decorations', (int) $d['id']);
            }
            journal('Médaille retirée', designation($m), $d['nom']);
        });
        message('ok', 'La décoration est retirée.');
    }
    rediriger(url('membre', ['id' => $m['id']]));
}
$actions = '';
if (est_moi($m)) {
    $actions .= bouton(url('mot-de-passe'), 'Changer de mot de passe');
}
if (!$m['ancien'] && est_grade() && (!est_moi($m) || est_admin())) {
    $actions .= bouton(url('promouvoir', ['membre' => $m['id']]), 'Promotion', 'primary') . bouton(url('decerner', ['membre' => $m['id']]), 'Médaille');
}
if (peut_modifier_fiche($m)) {
    $actions .= bouton(url('membre-edition', ['id' => $m['id']]), 'Modifier la fiche');
}
$oui = static fn($v) => $v ? '<span class="oui">Oui</span>' : '<span class="non">Non</span>';
debut(designation($m), trim($m['grade'] . ' ' . ($m['grade_nom'] ? '· ' . $m['grade_nom'] : '')) ?: 'Sans grade', libelle_postes(postes_de((int) $m['id'])) ?: ($m['ancien'] ? 'A quitté la légion' : 'Hors organigramme'), $actions);
$roles = array_filter(personnages(), static fn($x) => in_array((int) $m['id'], array_map('intval', array_column($x['joueurs'], 'id')), true));
echo '<div class="deux-col fiche"><section class="panneau"><h2>Fiche</h2><dl><div><dt>Statut</dt><dd>', pastille_statut(statut($m)), '</dd></div><div><dt>Spécialité</dt><dd>', h($m['specialite'] ?: 'Non renseignée'), '</dd></div>',
    '<div><dt>Dernière promotion</dt><dd>', h(date_fr($m['date_promo']) ?: 'Non renseignée'), $m['date_promo'] ? ' <span class="muted">(' . jours_depuis($m['date_promo']) . ' j)</span>' : '', '</dd></div>';
if ($roles) {
    echo '<div><dt>Personnage RP joué</dt><dd>', h(implode(', ', array_map('designation_perso', $roles))), '</dd></div>';
}
foreach (AUTORISATIONS as $k => $t) {
    echo '<div><dt>', h($t), '</dt><dd>', $oui($m[$k]), '</dd></div>';
}
echo '<div><dt>Steam ID</dt><dd class="code">', h($m['steam_id'] ?: 'Non renseigné'), '</dd></div>';
if ($sensible) {
    echo '<div><dt>Blâmes</dt><dd>', (int) $m['blames'], '</dd></div><div><dt>Marqueur</dt><dd>', h($m['marqueur'] ?: 'Aucun'), '</dd></div>';
}
echo '</dl>';
if ($off && trim((string) $m['notes']) !== '') {
    echo '<div class="encadre"><p><strong>Notes de commandement.</strong> ', nl2br(h($m['notes'])), '</p></div>';
}
if ($m['categorie'] === 'jedi' && $sensible) {
    echo '<h2>Suivi Jedi</h2><dl><div><dt>Grade Jedi</dt><dd>', h($m['jedi_grade'] ?: 'Non renseigné'), '</dd></div><div><dt>Spécialité Jedi</dt><dd>', h($m['jedi_specialite'] ?: 'Non renseignée'), '</dd></div>';
    foreach (QUOTAS_JEDI + FORMATIONS_JEDI as $k => $t) {
        echo '<div><dt>', h($t), isset(QUOTAS_JEDI[$k]) ? ' (quota du mois)' : '', '</dt><dd>', $oui($m[$k]), '</dd></div>';
    }
    echo '</dl>';
}
if ($sensible) {
    $res = lignes('SELECT * FROM {reserves} WHERE membre_id = ? ORDER BY en_cours DESC, debut DESC, id DESC', [$m['id']]);
    if ($res) {
        echo '<h2>Réserve</h2><ul class="simple">';
        foreach ($res as $r) {
            echo '<li>', $r['en_cours'] ? pastille('En cours', 'attention') : pastille('De retour', 'ok'), ' ', $r['debut'] ? 'du ' . h(date_fr($r['debut'])) . ' ' : '', $r['fin'] ? 'au ' . h(date_fr($r['fin'])) . ' ' : '', h($r['motif']), '</li>';
        }
        echo '</ul>';
    }
}
if (est_moi($m) || est_admin()) {
    $compte = ligne('SELECT id, staff FROM {comptes} WHERE membre_id = ?', [$m['id']]);
    $miens = $m['ancien'] ? [] : (sets_des_membres()[(int) $m['id']] ?? []);
    $base = role_de(['compte' => $compte ?? ['staff' => 0], 'membre' => $m]);
    $modifiable = est_admin() && !est_moi($m) && !$m['ancien'];
    echo '<h2>Permissions</h2><ul class="simple"><li><div><strong>', h(ROLES[$base]), '</strong><small>', !empty($compte['staff']) ? 'Rôle Staff' : 'De base, par son grade et son poste', '</small></div></li>';
    foreach ($miens as $s) {
        echo '<li><div><strong>', h($s['nom']), '</strong><small>', h($s['systeme'] ? 'Tous les droits' : implode(', ', array_map(static fn($d) => DROITS[$d][0] ?? $d, explode(',', $s['droits'])))), '</small></div>',
            $modifiable ? '<form method="post" action="' . h(url('permissions')) . '">' . champ_jeton() . '<input type="hidden" name="action" value="retirer"><input type="hidden" name="retour" value="membre"><input type="hidden" name="membre" value="' . (int) $m['id'] . '"><input type="hidden" name="set" value="' . (int) $s['id'] . '"><button class="btn">Retirer</button></form>' : '', '</li>';
    }
    echo '</ul>';
    $donnables = $modifiable ? array_filter(array_column(lignes('SELECT id, nom, systeme FROM {sets} ORDER BY systeme DESC, nom'), null, 'id'), static fn($s) => !isset($miens[(int) $s['id']]) && !($s['systeme'] && $base === 'admin')) : [];
    if ($donnables) {
        echo '<form method="post" class="relier espace-court" action="', h(url('permissions')), '">', champ_jeton(), '<input type="hidden" name="action" value="donner"><input type="hidden" name="retour" value="membre"><input type="hidden" name="membre" value="', (int) $m['id'], '">',
            choix('set', 'Ajouter un set', array_column($donnables, 'nom', 'id'), '', true, 'Choisir'), '<button class="btn">Ajouter</button></form>';
    }
}
echo '</section><section class="panneau"><h2>Décorations</h2>';
$deco = decorations_de((int) $m['id']);
if (!$deco) {
    echo '<p class="vide">Aucune décoration.</p>';
}
echo '<ul class="simple decos">';
foreach ($deco as $d) {
    echo '<li>', insigne($d, 40, true), '<div><strong>', h($d['nom']), $d['classe'] === 'ruban' ? ' ×' . (int) $d['niveau'] : '', '</strong>', $d['le'] ? '<small>Le ' . h(date_fr($d['le'])) . ($d['par_nom'] !== '' ? ', par ' . h($d['par_nom']) : '') . '</small>' : '', '</div><div class="ligne-actions">',
        $d['le'] && est_grade() ? '<a class="mini" href="' . url('annonce', ['type' => 'medaille', 'id' => $d['id']]) . '">Annonce</a>' : '',
        est_admin() ? confirmer('Retirer', $d['classe'] === 'ruban' && $d['niveau'] > 1 ? 'Retirer un ruban à ce membre ?' : 'Retirer cette décoration à ce membre ?', ['decoration' => $d['id']], 'Retirer') : '', '</div></li>';
}
echo '</ul></section><section class="panneau"><h2>Historique des grades</h2><ul class="simple">';
$hist = lignes('SELECT * FROM {promotions} WHERE membre_id = ? ORDER BY le DESC, id DESC', [$m['id']]);
foreach ($hist as $p) {
    echo '<li><div><strong>', $p['ancien_grade'] !== '' ? h($p['ancien_grade']) . ' → ' : '', h($p['nouveau_grade']), '</strong><small>Le ', h(date_fr($p['le'])), $p['par_nom'] !== '' ? ', par ' . h($p['par_nom']) : '', $p['type'] === 'reprise' ? ', situation à l’ouverture du site' : '', '</small>',
        trim((string) $p['motif']) !== '' ? '<p>' . nl2br(h($p['motif'])) . '</p>' : '', '</div>', $p['type'] === 'promotion' && est_grade() ? '<a class="mini" href="' . url('annonce', ['type' => 'promotion', 'id' => $p['id']]) . '">Annonce</a>' : '', '</li>';
}
echo '</ul>', $hist ? '' : '<p class="vide">Aucune promotion enregistrée.</p>', '</section></div>';
fin();
