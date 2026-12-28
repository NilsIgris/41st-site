<?php
if (!defined('SITE41')) { http_response_code(404); exit; }

exiger(a_droit('effectif'));
$id = param_id();
$m = $id ? membre_ou_erreur($id) : ['id' => 0, 'matricule' => '', 'nom' => '', 'grade_id' => null, 'grade' => null, 'categorie' => null, 'date_promo' => date('Y-m-d'), 'specialite_id' => null, 'marqueur_id' => null, 'blames' => 0,
    'steam_id' => '', 'notes' => '', 'ancien' => 0, 'jedi_grade' => '', 'jedi_specialite' => '', 'jedi_absence' => 0, 'maj_le' => ''] + array_fill_keys(array_keys(AUTORISATIONS + QUOTAS_JEDI + FORMATIONS_JEDI), 0);
if ($id) {
    exiger(peut_modifier_fiche($m));
}
$grades_permis = grades_de_fiche($m);
// Fiche créée depuis une inscription : matricule et nom repris, compte relié à l'enregistrement.
exiger(!param_id('compte') || est_admin()); // les comptes restent aux administrateurs
$inscrit = !$id && param_id('compte') ? ligne('SELECT * FROM {comptes} WHERE id = ? AND membre_id IS NULL AND staff = 0', [param_id('compte')]) : null;
if (!$id && param_id('compte') && !$inscrit) {
    throw new Introuvable('Cette inscription a déjà été traitée.');
}
if ($inscrit) {
    $m['matricule'] = ctype_digit($inscrit['identifiant']) ? $inscrit['identifiant'] : '';
    $m['nom'] = $inscrit['nom'];
}
$original = $m;
$cases = array_keys(AUTORISATIONS + QUOTAS_JEDI + FORMATIONS_JEDI + ['jedi_absence' => 1]);
$erreur = '';
if (est_post()) {
    try {
        $action = champ('action');
        if ($id && in_array($action, ['depart', 'retour', 'supprimer'], true)) {
            exiger($action !== 'supprimer' || est_admin());
            transaction(static function () use ($m, $action) {
                if ($action === 'supprimer') {
                    supprimer('membres', (int) $m['id']);
                } elseif ($action === 'depart') {
                    q('UPDATE {postes} SET membre_id = NULL, tempo = 0 WHERE membre_id = ?', [$m['id']]);
                    q('DELETE FROM {personnage_joueurs} WHERE membre_id = ?', [$m['id']]);
                    q('DELETE FROM {membre_sets} WHERE membre_id = ?', [$m['id']]);
                    q("UPDATE {propositions} SET statut = 'refusee', decide_nom = ?, decide_le = ?, reponse = 'Le membre a quitté la légion.' WHERE membre_id = ? AND statut = 'attente'", [nom_utilisateur(), maintenant(), $m['id']]);
                    modifier('membres', (int) $m['id'], ['ancien' => 1, 'maj_le' => maintenant()]);
                    // Le compte est retiré ; un compte Staff reste, mais n'est plus relié à la fiche.
                    q('DELETE FROM {comptes} WHERE membre_id = ? AND staff = 0', [$m['id']]);
                    q('UPDATE {comptes} SET membre_id = NULL, nom = ? WHERE membre_id = ?', [mb_substr(designation($m), 0, 60), $m['id']]);
                } else {
                    if ($m['matricule'] !== null && valeur('SELECT id FROM {membres} WHERE matricule = ? AND ancien = 0', [$m['matricule']])) {
                        throw new ErreurMetier('Ce matricule est maintenant porté par un membre présent.');
                    }
                    modifier('membres', (int) $m['id'], ['ancien' => 0, 'maj_le' => maintenant()]);
                }
                journal(['depart' => 'Départ de la légion', 'retour' => 'Retour au registre', 'supprimer' => 'Fiche supprimée'][$action], designation($m, true));
                garantir_admin();
            });
            message('ok', ['depart' => 'Le membre est passé dans les anciens. Ses postes sont libérés et son accès est coupé.', 'retour' => 'Le membre est de retour au registre. Recrée son compte si besoin.', 'supprimer' => 'La fiche est supprimée.'][$action]);
            rediriger($action === 'supprimer' ? url('effectif') : url('membre', ['id' => $m['id']]));
        }
        $d = ['matricule' => preg_replace('/[\s.\-]/', '', champ('matricule', 20)), 'nom' => champ('nom', 60), 'grade_id' => champ_id('grade_id'), 'date_promo' => champ_date('date_promo'), 'specialite_id' => champ_id('specialite_id'),
            'marqueur_id' => champ_id('marqueur_id'), 'blames' => max(0, min(99, (int) champ('blames', 3))), 'steam_id' => champ('steam_id', 120), 'notes' => champ('notes', 5000),
            'jedi_grade' => champ('jedi_grade', 60), 'jedi_specialite' => champ('jedi_specialite', 60)];
        foreach ($cases as $c) {
            $d[$c] = champ_case($c);
        }
        $m = array_merge($m, $d);
        $d['matricule'] = $d['matricule'] === '' ? null : $d['matricule'];
        if ($d['matricule'] !== null && !ctype_digit($d['matricule'])) {
            throw new ErreurMetier('Le matricule ne contient que des chiffres, avec ou sans tiret.');
        }
        if ($d['matricule'] === null && $d['nom'] === '') {
            throw new ErreurMetier('Indique au moins un matricule ou un nom.');
        }
        if (!isset($grades_permis[$d['grade_id'] ?? 0]) || ($d['specialite_id'] !== null && !isset(specialites()[$d['specialite_id']]))) {
            throw new ErreurMetier('Choisis un grade et une spécialité dans les listes.');
        }
        if ($id && champ('version', 30) !== $original['maj_le']) {
            throw new ErreurMetier('Quelqu’un a modifié cette fiche pendant ta saisie. Rouvre-la avant d’enregistrer.');
        }
        if ($d['matricule'] !== null && valeur('SELECT id FROM {membres} WHERE matricule = ? AND ancien = 0 AND id <> ?', [$d['matricule'], $id])) {
            throw new ErreurMetier('Ce matricule est déjà porté par un membre présent.');
        }
        $id = transaction(static function () use ($id, $d, $original, $inscrit) {
            $d['maj_le'] = maintenant();
            $code = grades()[$d['grade_id']]['code'];
            $change = (int) $original['grade_id'] !== (int) $d['grade_id'];
            if ($id && $change && $d['date_promo'] === $original['date_promo']) {
                $d['date_promo'] = date('Y-m-d'); // comme le faisait le script du tableau
            }
            if ($id) {
                modifier('membres', $id, $d);
                $compte = ligne('SELECT * FROM {comptes} WHERE membre_id = ?', [$id]);
                $nouveau = identifiant_membre($d);
                if ($compte && $compte['identifiant'] !== $nouveau) {
                    if (valeur('SELECT id FROM {comptes} WHERE identifiant = ? AND id <> ?', [$nouveau, $compte['id']])) {
                        throw new ErreurMetier('Un autre compte utilise déjà l’identifiant ' . $nouveau . '.');
                    }
                    modifier('comptes', (int) $compte['id'], ['identifiant' => $nouveau]);
                }
            } else {
                $id = inserer('membres', $d);
                if ($inscrit) {
                    relier_compte((int) $inscrit['id'], $id);
                }
            }
            if ($change) {
                inserer('promotions', ['membre_id' => $id, 'ancien_grade' => (string) $original['grade'], 'nouveau_grade' => $code, 'le' => $d['date_promo'] ?? date('Y-m-d'), 'par_nom' => nom_utilisateur(), 'motif' => '', 'type' => $original['id'] ? 'modification' : 'entree']);
            }
            journal($original['id'] ? 'Fiche modifiée' : 'Membre ajouté', designation($d), $change ? ($original['grade'] ?: 'sans grade') . ' → ' . $code : '');
            garantir_admin();
            return $id;
        });
        message('ok', $original['id'] ? 'La fiche est enregistrée.' : ($inscrit ? 'Le membre est au registre et son compte est ouvert.' : 'Le membre est au registre. Il peut créer son compte depuis la page de connexion.'));
        rediriger(url('membre', ['id' => $id]));
    } catch (ErreurMetier $e) {
        $erreur = $e->getMessage();
    }
}
debut($original['id'] ? 'Modifier ' . designation($original) : 'Ajouter un membre', 'Registre', $inscrit ? 'Fiche pour l’inscription de ' . ($inscrit['nom'] ?: $inscrit['identifiant']) . '. Son grade décidera de ses droits.' : '');
if ($erreur !== '') {
    echo '<p class="message erreur" role="alert">', h($erreur), '</p>';
}
echo '<form method="post" class="formulaire">', champ_jeton(), '<input type="hidden" name="version" value="', h($_POST['version'] ?? $original['maj_le']), '">',
    '<h2 class="large">Identité</h2>', saisie('matricule', 'Matricule', matricule($m['matricule']), ['maxlength' => 20, 'placeholder' => '55-50', 'aide' => 'Sert d’identifiant de connexion.']), saisie('nom', 'Nom', $m['nom'], ['maxlength' => 60]),
    choix('grade_id', 'Grade (donne les droits)', array_column($grades_permis, 'code', 'id'), $m['grade_id'], true, 'Choisir'), saisie('date_promo', 'Date de dernière promotion', $m['date_promo'], ['type' => 'date']),
    choix('specialite_id', 'Spécialité', array_column(specialites(), 'nom', 'id'), $m['specialite_id'], false, 'Non renseignée'), saisie('steam_id', 'Steam ID', $m['steam_id'], ['maxlength' => 120]),
    '<h2 class="large">Suivi</h2>', choix('marqueur_id', 'Marqueur', array_column(lignes('SELECT id, nom FROM {marqueurs} ORDER BY ordre'), 'nom', 'id'), $m['marqueur_id'], false, 'Aucun'), saisie('blames', 'Blâmes', $m['blames'], ['type' => 'number', 'min' => 0, 'max' => 99]);
foreach (AUTORISATIONS as $k => $t) {
    echo case_a_cocher($k, $t, $m[$k]);
}
echo zone('notes', 'Notes de commandement', $m['notes'], 3, 5000, false, 'Visibles à partir du grade d’officier.');
echo '<details class="large"', ($m['categorie'] ?? '') === 'jedi' ? ' open' : '', '><summary>Suivi Jedi</summary><div class="formulaire">', saisie('jedi_grade', 'Grade Jedi', $m['jedi_grade'], ['maxlength' => 60]), saisie('jedi_specialite', 'Spécialité Jedi', $m['jedi_specialite'], ['maxlength' => 60]);
foreach (QUOTAS_JEDI + FORMATIONS_JEDI + ['jedi_absence' => 'Absence (à partir de 4 jours)'] as $k => $t) {
    echo case_a_cocher($k, $t, $m[$k]);
}
echo '</div></details><div class="large boutons"><button class="btn primary">Enregistrer</button>', bouton($original['id'] ? url('membre', ['id' => $original['id']]) : url('effectif'), 'Annuler'), '</div></form>';
if ($original['id']) {
    echo '<div class="boutons espace">', $original['ancien'] ? confirmer('Remettre au registre', 'Le membre redevient présent, sans poste.', ['action' => 'retour'], 'Remettre au registre')
        : confirmer('Départ de la légion', 'Ses postes sont libérés et son compte est retiré. Ses médailles et son historique sont gardés.', ['action' => 'depart'], 'Confirmer le départ'),
        !est_admin() ? '' : confirmer('Supprimer définitivement', 'La fiche, le compte, les médailles et l’historique de ce membre sont effacés. Il n’y a pas de retour possible.', ['action' => 'supprimer'], 'Supprimer définitivement'), '</div>';
}
fin();
