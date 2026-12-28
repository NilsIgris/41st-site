<?php
if (!defined('SITE41')) { http_response_code(404); exit; }

exiger(est_admin());
$id = param_id();
$s = $id ? ligne('SELECT * FROM {sets} WHERE id = ? AND systeme = 0', [$id]) : ['id' => 0, 'nom' => '', 'description' => '', 'droits' => ''];
if (!$s) {
    throw new Introuvable('Ce set n’existe pas ou ne se modifie pas.');
}
$porteurs = $id ? (int) valeur('SELECT COUNT(*) FROM {membre_sets} WHERE set_id = ?', [$id]) : 0;
$coches = array_filter(explode(',', $s['droits']));
$erreur = '';
if (est_post()) {
    try {
        if ($id && champ('action') === 'supprimer') {
            transaction(static function () use ($id, $s, $porteurs) {
                supprimer('sets', $id);
                journal('Set supprimé', $s['nom'], pluriel($porteurs, 'membre concerné', 'membres concernés'));
            });
            message('ok', 'Le set est supprimé. Ses membres gardent leurs droits de base.');
            rediriger(url('permissions'));
        }
        $coches = array_values(array_intersect(array_keys(DROITS), array_filter(is_array($_POST['droits'] ?? null) ? $_POST['droits'] : [], 'is_string')));
        $s = array_merge($s, ['nom' => champ('nom', 60), 'description' => champ('description', 255)]);
        if ($s['nom'] === '') {
            throw new ErreurMetier('Donne un nom au set.');
        }
        if (!$coches) {
            throw new ErreurMetier('Coche au moins une permission.');
        }
        if (valeur('SELECT id FROM {sets} WHERE nom = ? AND id <> ?', [$s['nom'], $id])) {
            throw new ErreurMetier('Un autre set porte déjà ce nom.');
        }
        transaction(static function () use ($id, $s, $coches) {
            $d = ['nom' => $s['nom'], 'description' => $s['description'], 'droits' => implode(',', $coches)];
            if ($id) {
                modifier('sets', $id, $d);
            } else {
                inserer('sets', $d);
            }
            journal($id ? 'Set modifié' : 'Set créé', $s['nom'], implode(', ', array_map(static fn($c) => DROITS[$c][0], $coches)));
        });
        message('ok', $id ? 'Le set est à jour pour tous ses membres.' : 'Le set est créé. Ajoute maintenant des membres.');
        rediriger(url('permissions'));
    } catch (ErreurMetier $e) {
        $erreur = $e->getMessage();
    }
}
debut($id ? 'Modifier le set' : 'Créer un set', 'Permissions', $porteurs ? 'Le changement s’applique tout de suite à ' . pluriel($porteurs, 'membre', 'membres') . '.' : 'Un set regroupe des permissions, à donner ensuite aux membres de ton choix.');
if ($erreur !== '') {
    echo '<p class="message erreur" role="alert">', h($erreur), '</p>';
}
echo '<form method="post" class="formulaire">', champ_jeton(), saisie('nom', 'Nom', $s['nom'], ['required' => 1, 'maxlength' => 60, 'placeholder' => 'Rédacteur']), saisie('description', 'Description (facultatif)', $s['description'], ['maxlength' => 255]),
    '<fieldset class="large"><legend>Permissions</legend><div class="cases-droits">';
foreach (DROITS as $k => [$nom, $aide]) {
    echo '<label class="case"><input type="checkbox" name="droits[]" value="', $k, '"', in_array($k, $coches, true) ? ' checked' : '', '> <span><strong>', h($nom), '</strong><small>', h($aide), '</small></span></label>';
}
echo '</div></fieldset><p class="large muted">Les comptes, les permissions, les grades, le journal et la corbeille restent réservés aux administrateurs. Pour tout ouvrir à quelqu’un, donne-lui le set « Administrateur ».</p><div class="large boutons"><button class="btn primary">Enregistrer</button>', bouton(url('permissions'), 'Annuler'), '</div></form>';
if ($id) {
    echo '<div class="espace">', confirmer('Supprimer le set', $porteurs ? pluriel($porteurs, 'membre perd', 'membres perdent') . ' ces permissions. Leurs droits de base ne changent pas.' : 'Aucun membre ne l’a en ce moment.', ['action' => 'supprimer'], 'Supprimer'), '</div>';
}
fin();
