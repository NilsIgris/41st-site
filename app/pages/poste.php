<?php
if (!defined('SITE41')) { http_response_code(404); exit; }

$id = param_id();
$p = $id ? ligne(SQL_POSTES . ' WHERE p.id = ?', [$id]) : null;
if (!$p) {
    exiger(a_droit('organigramme'));
    if ($id) {
        throw new Introuvable('Ce poste n’existe plus.');
    }
    $un = unites()[param_id('unite')] ?? null;
    if (!$un) {
        throw new Introuvable('Cette unité n’existe plus.');
    }
    $p = ['id' => 0, 'unite_id' => $un['id'], 'unite' => $un['nom'], 'unite_type' => $un['type'], 'grade_id' => '', 'fonction' => 'soldat', 'titre' => 'Soldat', 'membre_id' => null, 'personnage_id' => null, 'tempo' => 0,
        'ordre' => 10 + (int) valeur('SELECT MAX(ordre) FROM {postes} WHERE unite_id = ?', [$un['id']])];
}
exiger(peut_affecter($p));
$admin = a_droit('organigramme');
$possibles = options_membres(affectables($p));
$ancien_titulaire = $p['membre_id'] ? membre((int) $p['membre_id']) : null;
$erreur = '';
if (est_post()) {
    try {
        if (champ('action') === 'supprimer') {
            exiger($admin && $p['id']);
            transaction(static function () use ($p) {
                supprimer('postes', (int) $p['id']);
                journal('Poste supprimé', $p['titre'] . ' · ' . $p['unite']);
            });
            message('ok', 'Le poste est supprimé.');
            rediriger(url('organisation'));
        }
        $mid = champ_id('membre_id');
        if ($mid !== null && !isset($possibles[$mid]) && $mid !== (int) $p['membre_id']) {
            throw new ErreurMetier('Tu ne peux pas affecter ce membre à ce poste.');
        }
        $d = ['membre_id' => $mid, 'tempo' => $mid ? champ_case('tempo') : 0];
        if ($admin) {
            $d += ['unite_id' => champ_id('unite_id'), 'grade_id' => champ_id('grade_id'), 'fonction' => champ('fonction'), 'titre' => champ('titre', 100), 'ordre' => (int) champ('ordre', 6)];
            $d['personnage_id'] = champ_id('personnage_id');
            if ($d['personnage_id'] !== null && !isset(personnages()[$d['personnage_id']])) {
                throw new ErreurMetier('Ce personnage RP n’existe plus.');
            }
            if ($d['personnage_id'] !== null && $mid !== null) {
                throw new ErreurMetier('Choisis un membre ou un personnage RP, pas les deux.');
            }
            if (!isset(unites()[$d['unite_id']]) || !isset(FONCTIONS[$d['fonction']]) || $d['titre'] === '' || ($d['grade_id'] !== null && !isset(grades()[$d['grade_id']]))) {
                throw new ErreurMetier('Choisis l’unité, la fonction et l’intitulé du poste.');
            }
        }
        transaction(static function () use ($p, $d) {
            if ($p['id']) {
                modifier('postes', (int) $p['id'], $d);
            } else {
                inserer('postes', $d);
            }
            $m = $d['membre_id'] ? membre($d['membre_id']) : null;
            $x = personnages()[$d['personnage_id'] ?? 0] ?? null;
            journal($p['id'] ? 'Poste modifié' : 'Poste créé', ($d['titre'] ?? $p['titre']) . ' · ' . $p['unite'], $m ? 'Titulaire : ' . designation($m, true) . ($d['tempo'] ? ' (tempo)' : '') : ($x ? 'Personnage RP : ' . designation_perso($x) : 'Poste vacant'));
        });
        message('ok', 'L’organigramme est à jour.');
        rediriger(url('organisation'));
    } catch (ErreurMetier $e) {
        $erreur = $e->getMessage();
        $p = array_merge($p, $d ?? []);
    }
}
if ($ancien_titulaire && !isset($possibles[$ancien_titulaire['id']])) {
    $possibles = [$ancien_titulaire['id'] => designation($ancien_titulaire, true)] + $possibles;
}
debut($p['id'] ? $p['titre'] : 'Nouveau poste', $p['unite'], $admin ? '' : 'Tu peux affecter un membre de ta compagnie, ou un membre sans poste. La nomination d’un chef de section demande l’accord de l’état-major (art. 9).');
if ($erreur !== '') {
    echo '<p class="message erreur" role="alert">', h($erreur), '</p>';
}
echo '<form method="post" class="formulaire">', champ_jeton(), choix('membre_id', 'Titulaire', $possibles, $p['membre_id'], false, 'Poste vacant');
if ($admin) {
    echo choix('personnage_id', 'Ou personnage RP', array_map('designation_perso', personnages()), $p['personnage_id'], false, 'Aucun'), choix('unite_id', 'Unité', array_column(unites(), 'nom', 'id'), $p['unite_id'], true), saisie('titre', 'Intitulé affiché', $p['titre'], ['required' => 1, 'maxlength' => 100]),
        choix('fonction', 'Fonction (donne les droits)', FONCTIONS, $p['fonction'], true), choix('grade_id', 'Grade prévu pour le poste', array_column(grades(), 'code', 'id'), $p['grade_id'], false, 'Aucun'),
        saisie('ordre', 'Ordre d’affichage', $p['ordre'], ['type' => 'number', 'min' => 0, 'max' => 99999]);
}
echo case_a_cocher('tempo', 'Poste tenu à titre temporaire (tempo)', $p['tempo']),
    '<div class="large boutons"><button class="btn primary">Enregistrer</button>', bouton(url('organisation'), 'Annuler'), '</div></form>';
if ($admin && $p['id']) {
    echo confirmer('Supprimer le poste', 'Le poste disparaît de l’organigramme. Le membre reste au registre.', ['action' => 'supprimer'], 'Supprimer');
}
fin();
