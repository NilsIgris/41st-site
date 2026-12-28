<?php
if (!defined('SITE41')) { http_response_code(404); exit; }

exiger(a_droit('effectif'));
$id = param_id();
$x = $id ? (personnages()[$id] ?? null) : ['id' => 0, 'titre' => '', 'matricule' => '', 'nom' => '', 'grade_id' => null, 'joueurs' => [], 'postes' => [], 'ordre' => 10 + (int) valeur('SELECT MAX(ordre) FROM {personnages}')];
if (!$x) {
    throw new Introuvable('Ce personnage n’existe plus.');
}
$joueurs = array_map('intval', array_column($x['joueurs'], 'id'));
$erreur = '';
if (est_post()) {
    try {
        if ($id && champ('action') === 'supprimer') {
            transaction(static function () use ($id, $x) {
                supprimer('personnages', $id);
                journal('Personnage RP supprimé', designation_perso($x));
            });
            message('ok', 'Le personnage est supprimé.');
            rediriger(url('effectif'));
        }
        $d = ['titre' => champ('titre', 40), 'matricule' => preg_replace('/[\s.\-]/', '', champ('matricule', 20)), 'nom' => champ('nom', 60), 'grade_id' => champ_id('grade_id')];
        $presents = array_map('intval', array_column(membres_actuels(), 'id'));
        $joueurs = array_values(array_intersect($presents, array_map('intval', array_filter(is_array($_POST['joueurs'] ?? null) ? $_POST['joueurs'] : [], 'is_string'))));
        $x = array_merge($x, $d);
        $d['matricule'] = $d['matricule'] === '' ? null : $d['matricule'];
        if ($d['nom'] === '') {
            throw new ErreurMetier('Donne un nom au personnage.');
        }
        if ($d['matricule'] !== null && !ctype_digit($d['matricule'])) {
            throw new ErreurMetier('Le matricule ne contient que des chiffres, avec ou sans tiret.');
        }
        if ($d['grade_id'] !== null && !isset(grades()[$d['grade_id']])) {
            throw new ErreurMetier('Choisis un grade dans la liste.');
        }
        transaction(static function () use ($id, $d, $x, $joueurs) {
            if ($id) {
                modifier('personnages', $id, $d);
                q('DELETE FROM {personnage_joueurs} WHERE personnage_id = ?', [$id]);
            } else {
                $id = inserer('personnages', $d + ['ordre' => $x['ordre']]);
            }
            foreach ($joueurs as $j) {
                inserer('personnage_joueurs', ['personnage_id' => $id, 'membre_id' => $j]);
            }
            journal($x['id'] ? 'Personnage RP modifié' : 'Personnage RP ajouté', designation_perso($d), pluriel(count($joueurs), 'joueur', 'joueurs'));
        });
        message('ok', $x['id'] ? 'Le personnage est enregistré.' : 'Le personnage est ajouté. Pour lui donner un poste, passe par la page Organisation.');
        rediriger(url('effectif'));
    } catch (ErreurMetier $e) {
        $erreur = $e->getMessage();
    }
}
debut($id ? 'Modifier ' . designation_perso($x) : 'Ajouter un personnage RP', 'Personnages RP', 'Un rôle du RP, sans fiche d’effectif ni compte. Coche les membres qui le jouent.');
if ($erreur !== '') {
    echo '<p class="message erreur" role="alert">', h($erreur), '</p>';
}
echo '<form method="post" class="formulaire">', champ_jeton(), saisie('titre', 'Titre (facultatif)', $x['titre'], ['maxlength' => 40, 'placeholder' => 'Générale']), saisie('nom', 'Nom', $x['nom'], ['required' => 1, 'maxlength' => 60]),
    saisie('matricule', 'Matricule (facultatif)', matricule($x['matricule']), ['maxlength' => 20, 'placeholder' => '10-04']), choix('grade_id', 'Grade', array_column(grades(), 'code', 'id'), $x['grade_id'], false, 'Aucun'),
    '<fieldset class="large"><legend>Joué par</legend><div class="cases">';
foreach (membres_actuels() as $m) {
    echo '<label class="case"><input type="checkbox" name="joueurs[]" value="', (int) $m['id'], '"', in_array((int) $m['id'], $joueurs, true) ? ' checked' : '', '> <span>', h(designation($m, true)), '</span></label>';
}
echo '</div></fieldset><div class="large boutons"><button class="btn primary">Enregistrer</button>', bouton(url('effectif'), 'Annuler'), '</div></form>';
if ($id) {
    echo '<div class="espace">', confirmer('Supprimer le personnage', 'Ses postes redeviennent vacants. Les membres qui le jouent ne changent pas.', ['action' => 'supprimer'], 'Supprimer'), '</div>';
}
fin();
