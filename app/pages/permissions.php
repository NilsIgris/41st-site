<?php
if (!defined('SITE41')) { http_response_code(404); exit; }

exiger(est_admin());
if (est_post()) {
    $m = membre_ou_erreur((int) champ_id('membre'));
    $s = ligne('SELECT * FROM {sets} WHERE id = ?', [(int) champ_id('set')]);
    $retour = champ('retour') === 'membre' ? url('membre', ['id' => $m['id']]) : url('permissions');
    try {
        if (!$s) {
            throw new ErreurMetier('Ce set n’existe plus.');
        }
        if (est_moi($m)) {
            throw new ErreurMetier('Tu ne peux pas modifier tes propres permissions. Demande à un autre administrateur.');
        }
        if ($m['ancien']) {
            throw new ErreurMetier('Ce membre a quitté la légion.');
        }
        $a = isset(sets_des_membres()[(int) $m['id']][(int) $s['id']]);
        if (champ('action') === 'donner' && !$a) {
            transaction(static function () use ($m, $s) {
                inserer('membre_sets', ['membre_id' => $m['id'], 'set_id' => $s['id']]);
                journal('Permission donnée', designation($m, true), $s['nom']);
            });
            message('ok', designation($m, true) . ' a maintenant le set « ' . $s['nom'] . ' ».' . (valeur('SELECT id FROM {comptes} WHERE membre_id = ?', [$m['id']]) ? '' : ' Il prendra effet quand son compte sera ouvert.'));
        } elseif (champ('action') === 'retirer' && $a) {
            transaction(static function () use ($m, $s) {
                q('DELETE FROM {membre_sets} WHERE membre_id = ? AND set_id = ?', [$m['id'], $s['id']]);
                journal('Permission retirée', designation($m, true), $s['nom']);
                garantir_admin();
            });
            message('ok', designation($m, true) . ' n’a plus le set « ' . $s['nom'] . ' ».');
        }
    } catch (ErreurMetier $e) {
        message('erreur', $e->getMessage());
    }
    rediriger($retour);
}
$sets = lignes('SELECT * FROM {sets} ORDER BY systeme DESC, nom');
$membres = membres_actuels();
$staff = array_column(lignes('SELECT membre_id FROM {comptes} WHERE staff = 1 AND membre_id IS NOT NULL'), 'membre_id');
$hors = lignes('SELECT identifiant, nom FROM {comptes} WHERE staff = 1 AND membre_id IS NULL ORDER BY nom');
debut('Permissions', 'Administration', 'Chacun a les droits de son grade et de son poste. Un set en ajoute à un membre, sans changer son grade.', bouton(url('permission-set'), 'Créer un set', 'primary') . bouton(url('admin'), 'Retour'));
echo '<div class="sets">';
foreach ($sets as $s) {
    $sid = (int) $s['id'];
    $avec = array_filter($membres, static fn($m) => isset(sets_des_membres()[(int) $m['id']][$sid]));
    $de_base = $s['systeme'] ? array_filter($membres, static fn($m) => admin_de_base($m, ['staff' => in_array($m['id'], $staff)])) : [];
    echo '<section class="panneau set"><h2>', h($s['nom']), $s['systeme'] ? '' : crayon(url('permission-set', ['id' => $sid]), 'Modifier le set ' . $s['nom']), '</h2>', $s['description'] !== '' ? '<p class="muted">' . h($s['description']) . '</p>' : '';
    if (!$s['systeme']) {
        echo '<ul class="droits">';
        foreach (explode(',', $s['droits']) as $d) {
            echo isset(DROITS[$d]) ? '<li title="' . h(DROITS[$d][1]) . '">' . h(DROITS[$d][0]) . '</li>' : '';
        }
        echo '</ul>';
    }
    if ($s['systeme']) {
        echo '<h3 class="wt">De base, par le grade ou le rôle Staff</h3><div class="etiquettes">', implode('', array_map(static fn($m) => etiquette_membre($m), $de_base)),
            implode('', array_map(static fn($c) => '<span class="etiquette">' . h($c['nom'] ?: $c['identifiant']) . ' <small>Staff</small></span>', $hors)), '</div>';
    }
    echo '<h3 class="wt">', $s['systeme'] ? 'Ajoutés par ce set' : 'Membres', '</h3>', $avec ? '<div class="etiquettes">' : '<p class="vacant">Personne pour le moment</p>';
    foreach ($avec as $m) {
        echo '<span class="etiquette avec-retrait">', lien_membre($m, true), est_moi($m) ? '' : '<form method="post">' . champ_jeton() . '<input type="hidden" name="action" value="retirer"><input type="hidden" name="membre" value="' . (int) $m['id'] . '"><input type="hidden" name="set" value="' . $sid . '"><button aria-label="Retirer ' . h($s['nom'] . ' à ' . designation($m)) . '" title="Retirer">×</button></form>', '</span>';
    }
    echo $avec ? '</div>' : '';
    $reste = array_filter($membres, static fn($k) => !isset($avec[$k]) && !isset($de_base[$k]) && !est_moi($membres[$k]), ARRAY_FILTER_USE_KEY);
    echo $reste ? '<form method="post" class="relier">' . champ_jeton() . '<input type="hidden" name="action" value="donner"><input type="hidden" name="set" value="' . $sid . '">' . choix('membre', 'Ajouter un membre', options_membres($reste), '', true, 'Choisir') . '<button class="btn">Ajouter</button></form>' : '', '</section>';
}
echo '</div><section class="groupe"><h2 class="group-title">Droits de base</h2><ul class="simple">';
foreach (['Homme du rang' => 'Lecture seule.', 'Sous-officier' => 'Voit la blacklist, propose promotions et médailles. Selon son poste : ajoute des documents, promeut jusqu’à CPL-C et décerne la 3e classe dans sa section.',
    'Officier' => 'Gère les documents de son périmètre, promeut en dessous de son grade, voit le tableau de bord et les blâmes.', 'Jedi' => 'Promeut dans toute la légion, dans la limite du poste occupé.',
    'Officier supérieur et Staff' => 'Administrateur : tout.'] as $n => $t) {
    echo '<li><div><strong>', h($n), '</strong><small>', h($t), '</small></div></li>';
}
echo '</ul></section>';
fin();
