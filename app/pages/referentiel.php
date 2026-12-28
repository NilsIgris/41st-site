<?php
if (!defined('SITE41')) { http_response_code(404); exit; }

$gardes = ['blocs' => 'contenu', 'codes_radio' => 'contenu', 'fiches_poste' => 'contenu', 'blacklist' => 'blacklist_gerer', 'reserves' => 'effectif', 'unites' => 'organigramme', 'postes' => 'organigramme'];
exiger(isset($gardes[param('t')]) ? a_droit($gardes[param('t')]) : est_admin());
/* Listes et textes modifiables. Chaque champ : [libellé, type, options].
   Types : texte, long, nombre, case, date, choix. */
$opt = static fn(string $sql) => static fn() => array_column(lignes($sql), 'nom', 'id');
$membres = static fn() => options_membres(lignes(SQL_MEMBRES . ' WHERE m.ancien = 0 ORDER BY g.ordre, m.nom'));
$ordre = ['Ordre d’affichage', 'nombre', []];
$defs = [
    'grades' => ['Grades', 'Le niveau de droits d’un grade s’applique tout de suite à tous ses titulaires.', ['code', 'nom', 'categorie', 'ordre'], 'ordre, id', [
        'code' => ['Code', 'texte', ['requis' => 1, 'max' => 20]], 'nom' => ['Nom complet', 'texte', ['max' => 60]],
        'categorie' => ['Catégorie (niveau de droits)', 'choix', ['requis' => 1, 'options' => CATEGORIES]], 'ordre' => ['Rang : le plus petit est le plus haut grade', 'nombre', []],
        'promo_section' => ['Peut être donné par un chef de section ou son adjoint (art. 12 et 13)', 'case', []]]],
    'specialites' => ['Spécialités', '', ['nom', 'documents', 'ordre'], 'ordre, id', [
        'nom' => ['Nom', 'texte', ['requis' => 1, 'max' => 60]], 'ordre' => $ordre, 'documents' => ['Rubrique de documents', 'case', []], 'reserve' => ['Place ses membres en réserve', 'case', []]]],
    'marqueurs' => ['Marqueurs', '', ['nom', 'absence', 'bloque_promo'], 'ordre, id', [
        'nom' => ['Nom', 'texte', ['requis' => 1, 'max' => 60]], 'ordre' => $ordre, 'absence' => ['Passe le statut à « En absence »', 'case', []], 'bloque_promo' => ['Interdit les promotions', 'case', []]]],
    'medailles' => ['Médailles', '', ['nom', 'classe'], 'ordre, id', [
        'nom' => ['Nom', 'texte', ['requis' => 1, 'max' => 100]], 'classe' => ['Classe (décide qui peut la décerner)', 'choix', ['requis' => 1, 'options' => CLASSES]], 'icone' => ['Insigne', 'choix', ['options' => array_map(static fn($i) => $i[0], insignes()), 'vide' => 'Automatique (initiales)']], 'ordre' => $ordre, 'description' => ['Description', 'long', ['max' => 3000]]]],
    'unites' => ['Unités', 'L’unité de rattachement et la spécialité fixent le périmètre des responsables.', ['nom', 'type', 'parent_id', 'specialite_id'], 'ordre, id', [
        'nom' => ['Nom', 'texte', ['requis' => 1, 'max' => 100]], 'type' => ['Type', 'choix', ['requis' => 1, 'options' => TYPES_UNITE]],
        'parent_id' => ['Compagnie de rattachement (sections seulement)', 'choix', ['options' => $opt("SELECT id, nom FROM {unites} WHERE type = 'compagnie' ORDER BY ordre")]],
        'specialite_id' => ['Spécialité', 'choix', ['options' => $opt('SELECT id, nom FROM {specialites} ORDER BY ordre')]], 'sous_titre' => ['Sous-titre', 'texte', ['max' => 200]], 'ordre' => $ordre]],
    'postes' => ['Postes', '', ['unite_id', 'titre', 'grade_id', 'membre_id'], 'unite_id, ordre, id', []],
    'reserves' => ['Réserve', '« En cours » place le membre en statut Réserve.', ['membre_id', 'debut', 'fin', 'motif', 'en_cours'], 'en_cours DESC, debut DESC, id DESC', [
        'membre_id' => ['Membre', 'choix', ['requis' => 1, 'options' => $membres]], 'debut' => ['Début', 'date', []], 'fin' => ['Fin', 'date', []], 'motif' => ['Information', 'texte', ['max' => 255]], 'en_cours' => ['En cours', 'case', ['defaut' => 1]]]],
    'blacklist' => ['Blacklist', 'Le tableau de bord signale un membre présent dans cette liste.', ['nom', 'steam64', 'steam0', 'motif'], 'nom', [
        'nom' => ['Nom ou matricule', 'texte', ['requis' => 1, 'max' => 100]], 'steam64' => ['Steam ID 64', 'texte', ['max' => 60]], 'steam0' => ['Steam ID (STEAM_0)', 'texte', ['max' => 60]], 'motif' => ['Motif', 'texte', ['max' => 255]]]],
    'codes_radio' => ['Codes radio', 'Une rubrique dont tous les codes font une seule lettre s’affiche en alphabet.', ['rubrique', 'code', 'signification'], 'ordre, id', [
        'rubrique' => ['Rubrique', 'texte', ['requis' => 1, 'max' => 80]], 'code' => ['Code', 'texte', ['requis' => 1, 'max' => 20]], 'signification' => ['Signification', 'texte', ['requis' => 1, 'max' => 255]], 'prononciation' => ['Prononciation (alphabet)', 'texte', ['max' => 60]], 'ordre' => $ordre]],
    'fiches_poste' => ['Fiches de poste', '', ['rubrique', 'titre'], 'ordre, id', [
        'rubrique' => ['Rubrique', 'texte', ['requis' => 1, 'max' => 80]], 'etiquette' => ['Étiquette', 'texte', ['max' => 40]], 'titre' => ['Titre', 'texte', ['requis' => 1, 'max' => 100]], 'ordre' => $ordre,
        'intro' => ['Présentation', 'long', ['max' => 2000]], 'points' => ['Points, un par ligne', 'long', ['max' => 5000]]]],
    'blocs' => ['Textes', '', ['titre'], 'id', ['titre' => ['Titre', 'texte', ['requis' => 1, 'max' => 150]], 'contenu' => ['Texte', 'long', ['max' => 10000, 'aide' => '« - » en début de ligne fait une liste, **mot** met en gras.']]]],
];
$t = param('t');
if (!isset($defs[$t])) {
    throw new Introuvable('Cette liste n’existe pas.');
}
[$titre, $aide, $colonnes, $tri, $champs] = $defs[$t];
$fixe = $t === 'blocs'; // textes attendus par les pages : ni ajout ni suppression
$options = static fn(array $c) => is_callable($c[2]['options']) ? $c[2]['options']() : $c[2]['options'];
$retours = ['unites' => 'organisation', 'postes' => 'organisation', 'medailles' => 'medailles', 'codes_radio' => 'radio', 'fiches_poste' => 'postes', 'blacklist' => 'blacklist'];
$qui = param('id');

if ($t === 'postes' || $qui === '') {
    // Liste
    $l = $t === 'postes'
        ? lignes(SQL_POSTES . ' ORDER BY u.ordre, p.ordre, p.id')
        : lignes('SELECT * FROM {' . $t . '} ORDER BY ' . $tri);
    debut($titre, 'Administration', $aide, (est_admin() ? bouton(url('admin'), 'Retour') : '') . (!$fixe && $t !== 'postes' ? bouton(url('referentiel', ['t' => $t, 'id' => 'nouveau']), 'Ajouter', 'primary') : '') . (isset($retours[$t]) ? bouton(url($retours[$t]), 'Voir la page') : ''));
    if ($t === 'postes') {
        echo '<p class="info">Pour ajouter un poste, passe par la page Organisation.</p><div class="scroll"><table class="cartes"><thead><tr><th>Unité</th><th>Intitulé</th><th>Fonction</th><th>Grade prévu</th><th>Titulaire</th><th></th></tr></thead><tbody>';
        foreach ($l as $x) {
            echo '<tr><td>', h($x['unite']), '</td><td>', h($x['titre']), '</td><td class="petit">', h(FONCTIONS[$x['fonction']] ?? $x['fonction']), '</td><td class="grade">', h($x['grade']), '</td><td>', $x['membre_id'] ? lien_membre($x) . ($x['tempo'] ? ' <span class="tempo">tempo</span>' : '') : ($x['personnage_id'] ? h(designation_perso(['titre' => $x['perso_titre'], 'matricule' => $x['perso_matricule'], 'nom' => $x['perso_nom']])) . ' ' . pastille('Perso RP', 'attention') : '<span class="vacant">Vacant</span>'), '</td><td>', bouton(url('poste', ['id' => $x['id']]), 'Modifier'), '</td></tr>';
        }
        echo '</tbody></table></div>';
        fin();
        return;
    }
    $listes = [];
    echo $l ? '<div class="scroll"><table class="cartes"><thead><tr>' : '<p class="vide">La liste est vide.</p>';
    if ($l) {
        foreach ($colonnes as $c) {
            echo '<th>', h(preg_replace('/\s*[(:].*$/u', '', $champs[$c][0])), '</th>';
            if ($champs[$c][1] === 'choix') {
                $listes[$c] = $options($champs[$c]);
            }
        }
        echo '<th></th></tr></thead><tbody>';
        foreach ($l as $x) {
            echo '<tr>';
            foreach ($colonnes as $c) {
                $type = $champs[$c][1];
                echo '<td>', h($type === 'case' ? ($x[$c] ? 'Oui' : 'Non') : ($type === 'date' ? date_fr($x[$c]) : ($type === 'choix' ? ($listes[$c][$x[$c] ?? ''] ?? '') : $x[$c]))), '</td>';
            }
            echo '<td>', bouton(url('referentiel', ['t' => $t, 'id' => $x['id']]), 'Modifier'), '</td></tr>';
        }
        echo '</tbody></table></div>';
    }
    fin();
    return;
}

// Fiche
$id = ctype_digit($qui) ? (int) $qui : 0;
if ($id) {
    $x = ligne('SELECT * FROM {' . $t . '} WHERE id = ?', [$id]);
    if (!$x) {
        throw new Introuvable('Cet élément n’existe plus.');
    }
} else {
    if ($fixe || $qui !== 'nouveau') {
        throw new Introuvable('Cette page n’existe pas.');
    }
    $x = array_map(static fn($c) => $c[2]['defaut'] ?? ($c[1] === 'case' || $c[1] === 'nombre' ? 0 : ''), $champs);
    if (isset($champs['ordre'])) {
        $x['ordre'] = 10 + (int) valeur('SELECT MAX(ordre) FROM {' . $t . '}');
    }
}
$nommer = static fn(array $x) => $x['nom'] ?? $x['titre'] ?? $x['code'] ?? ('n° ' . ($x['id'] ?? ''));
$suite = isset($retours[$t]) && $t !== 'codes_radio' ? url($retours[$t]) : url('referentiel', ['t' => $t]);
$erreur = '';
if (est_post()) {
    try {
        if (champ('action') === 'supprimer') {
            exiger($id && !$fixe);
            transaction(static function () use ($t, $id, $titre, $x, $nommer) {
                supprimer($t, $id);
                journal('Suppression', $titre . ' : ' . $nommer($x));
                garantir_admin();
            });
            message('ok', 'L’élément est supprimé.');
            rediriger($suite);
        }
        $d = [];
        foreach ($champs as $k => $c) {
            [$lib, $type, $o] = $c;
            if ($type === 'case') {
                $d[$k] = champ_case($k);
            } elseif ($type === 'nombre') {
                $d[$k] = max(-999999, min(999999, (int) champ($k, 7)));
            } elseif ($type === 'date') {
                $d[$k] = champ_date($k);
            } elseif ($type === 'choix') {
                $v = champ($k, 40);
                if ($v === '' && empty($o['requis'])) {
                    $d[$k] = null;
                } elseif (!array_key_exists($v, $options($c))) {
                    throw new ErreurMetier('Choisis une valeur dans la liste « ' . $lib . ' ».');
                } else {
                    $d[$k] = $v;
                }
            } else {
                $d[$k] = champ($k, $o['max'] ?? 255);
                if ($d[$k] === '' && !empty($o['requis'])) {
                    throw new ErreurMetier('Le champ « ' . $lib . ' » est obligatoire.');
                }
            }
        }
        if ($t === 'unites') {
            if ($d['type'] !== 'section') {
                $d['parent_id'] = null;
            } elseif ($id && (int) $d['parent_id'] === $id) {
                throw new ErreurMetier('Une unité ne peut pas dépendre d’elle-même.');
            }
            if ($id && $d['type'] !== 'compagnie' && valeur('SELECT id FROM {unites} WHERE parent_id = ? LIMIT 1', [$id])) {
                throw new ErreurMetier('Des sections dépendent de cette compagnie. Rattache-les ailleurs avant de changer son type.');
            }
        }
        if ($t === 'medailles') {
            $d['icone'] = (string) $d['icone'];
            if ($d['icone'] !== '' && ($autre = valeur('SELECT nom FROM {medailles} WHERE icone = ? AND id <> ?', [$d['icone'], $id]))) {
                throw new ErreurMetier('Cet insigne est déjà celui de « ' . $autre . ' ». Chaque médaille a le sien.');
            }
        }
        if ($t === 'reserves' && $d['debut'] && $d['fin'] && $d['fin'] < $d['debut']) {
            throw new ErreurMetier('La date de fin est avant la date de début.');
        }
        try {
            transaction(static function () use ($t, $id, $d, $titre, $nommer) {
                if ($id) {
                    modifier($t, $id, $d);
                } else {
                    inserer($t, $d);
                }
                $obj = $t === 'reserves' ? designation(membre((int) $d['membre_id'])) : $nommer($d);
                journal($id ? 'Modification' : 'Ajout', $titre . ' : ' . $obj);
                garantir_admin();
            });
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new ErreurMetier('Cette valeur existe déjà dans la liste.');
            }
            throw $e;
        }
        message('ok', 'C’est enregistré.');
        rediriger($suite);
    } catch (ErreurMetier $e) {
        $erreur = $e->getMessage();
        foreach ($champs as $k => $c) {
            $x[$k] = $c[1] === 'case' ? champ_case($k) : champ($k, $c[2]['max'] ?? 255);
        }
    }
}
debut($id ? 'Modifier' : 'Ajouter', $titre, $aide);
if ($erreur !== '') {
    echo '<p class="message erreur" role="alert">', h($erreur), '</p>';
}
echo '<form method="post" class="formulaire">', champ_jeton();
foreach ($champs as $k => $c) {
    [$lib, $type, $o] = $c;
    $requis = !empty($o['requis']);
    if ($type === 'case') {
        echo case_a_cocher($k, $lib, $x[$k]);
    } elseif ($type === 'long') {
        echo zone($k, $lib, $x[$k], $o['max'] >= 5000 ? 10 : 4, $o['max'], $requis, $o['aide'] ?? '');
    } elseif ($type === 'choix') {
        echo choix($k, $lib, $options($c), $x[$k], $requis, $requis && $id ? null : ($requis ? 'Choisir' : ($o['vide'] ?? 'Aucune')));
    } else {
        echo saisie($k, $lib, $x[$k], ['type' => ['nombre' => 'number', 'date' => 'date'][$type] ?? 'text', 'required' => $requis] + (isset($o['max']) ? ['maxlength' => $o['max']] : []));
    }
}
echo '<div class="large boutons"><button class="btn primary">Enregistrer</button>', bouton($suite, 'Annuler'), '</div></form>';
if ($id && !$fixe) {
    echo '<div class="espace">', confirmer('Supprimer', $t === 'unites' || $t === 'grades' || $t === 'specialites' || $t === 'medailles' ? 'Possible seulement si plus rien n’utilise cet élément.' : 'L’élément est retiré de la liste.', ['action' => 'supprimer'], 'Supprimer'), '</div>';
}
fin();
