<?php
if (!defined('SITE41')) { http_response_code(404); exit; }

$id = param_id();
$rubriques = rubriques_documents();
if ($id) {
    $d = ligne('SELECT * FROM {documents} WHERE id = ?', [$id]);
    if (!$d) {
        throw new Introuvable('Ce document n’existe pas ou plus.');
    }
    exiger(peut_modifier_document($d));
} else {
    exiger((bool) $rubriques);
    $s = param('spe');
    $d = ['id' => 0, 'titre' => '', 'corps' => '', 'specialite_id' => ctype_digit($s) && in_array((int) $s, $rubriques, true) ? (int) $s : $rubriques[0], 'reserve_officiers' => 0, 'revision' => 1];
}
$original = $d;
$fichiers = $id ? fichiers_de($id) : [];
$erreur = '';
if (est_post()) {
    try {
        $spe = champ('specialite', 10);
        $d = array_merge($d, ['titre' => champ('titre', 150), 'corps' => champ('corps', 200000), 'specialite_id' => ctype_digit($spe) ? (int) $spe : -1, 'reserve_officiers' => est_officier() ? champ_case('reserve_officiers') : (int) $original['reserve_officiers']]);
        if ($d['titre'] === '') {
            throw new ErreurMetier('Donne un titre au document.');
        }
        if (!in_array($d['specialite_id'], $rubriques, true)) {
            throw new ErreurMetier('Tu ne peux pas ranger un document dans cette rubrique.');
        }
        if ($id && (int) champ('revision', 10) !== (int) $original['revision']) {
            throw new ErreurMetier('Quelqu’un a modifié ce document pendant ta saisie. Copie ton texte, puis rouvre le document pour y reporter tes changements.');
        }
        $recus = fichiers_recus('fichiers');
        if ($d['corps'] === '' && !$recus && !$fichiers) {
            throw new ErreurMetier('Écris un texte ou joins au moins un fichier.');
        }
        $retires = array_filter($fichiers, static fn($f) => in_array((string) $f['id'], is_array($_POST['retirer'] ?? null) ? $_POST['retirer'] : [], true));
        $id = transaction(static function () use ($id, $d, $recus, $retires) {
            $ligne = ['titre' => $d['titre'], 'corps' => $d['corps'], 'specialite_id' => $d['specialite_id'] ?: null, 'reserve_officiers' => $d['reserve_officiers'], 'maj_nom' => nom_utilisateur(), 'maj_le' => maintenant()];
            if ($id) {
                modifier('documents', $id, $ligne + ['revision' => (int) $d['revision'] + 1]);
            } else {
                $id = inserer('documents', $ligne + ['auteur_id' => utilisateur()['compte']['id'], 'auteur_nom' => nom_utilisateur(), 'cree_le' => maintenant()]);
            }
            foreach ($retires as $f) {
                supprimer('fichiers', (int) $f['id']);
            }
            enregistrer_fichiers($id, $recus);
            $detail = array_filter([$recus ? pluriel(count($recus), 'fichier ajouté', 'fichiers ajoutés') : '', $retires ? pluriel(count($retires), 'fichier retiré', 'fichiers retirés') : '']);
            journal((int) $d['id'] ? 'Document modifié' : 'Document ajouté', $d['titre'], implode(', ', $detail));
            return $id;
        });
        effacer_du_disque($retires);
        message('ok', 'Le document est enregistré.');
        rediriger(url('document', ['id' => $id]));
    } catch (ErreurMetier $e) {
        $erreur = $e->getMessage() . (!empty($_FILES['fichiers']['name'][0]) ? ' Choisis de nouveau tes fichiers avant d’enregistrer.' : '');
    }
}
$spes = specialites();
$opts = [];
foreach ($rubriques as $r) {
    $opts[$r] = $r ? $spes[$r]['nom'] : 'Légion (documents généraux)';
}
debut($original['id'] ? 'Modifier le document' : 'Ajouter un document', $original['id'] ? $original['titre'] : 'Documents');
if ($erreur !== '') {
    echo '<p class="message erreur" role="alert">', h($erreur), '</p>';
}
echo '<form method="post" enctype="multipart/form-data" class="formulaire">', champ_jeton(), '<input type="hidden" name="revision" value="', h($_POST['revision'] ?? $original['revision']), '">',
    saisie('titre', 'Titre', $d['titre'], ['required' => 1, 'maxlength' => 150]), choix('specialite', 'Rubrique', $opts, $d['specialite_id'] ?? 0, true),
    '<div class="large outils" data-outils hidden><button type="button" class="btn" data-debut="## ">Titre</button><button type="button" class="btn" data-debut="### ">Sous-titre</button><button type="button" class="btn" data-autour="**">Gras</button><button type="button" class="btn" data-autour="*">Italique</button><button type="button" class="btn" data-debut="- ">Liste</button><button type="button" class="btn" data-debut="> ">Encadré</button></div>',
    zone('corps', 'Texte', $d['corps'], 20, 200000, false, 'Une ligne vide sépare deux paragraphes. « ## » fait un titre, « - » une liste, « > » un encadré, **mot** met en gras. Laisse vide si le document est un PDF joint.');
if ($fichiers) {
    echo '<fieldset class="large"><legend>Fichiers joints</legend><ul class="simple">';
    foreach ($fichiers as $f) {
        $img = strpos($f['mime'], 'image/') === 0;
        echo '<li><div class="fichier">', $img ? '<img src="fichier.php?id=' . (int) $f['id'] . '" alt="" width="64" height="48" loading="lazy">' : '', '<div><strong>', h($f['nom']), '</strong><small>', taille_lisible((int) $f['taille']), $img ? ', à placer avec <code>[image:' . (int) $f['id'] . '|légende]</code>' : '', '</small></div></div><div class="ligne-actions">',
            $img ? '<button type="button" class="btn" data-inserer="[image:' . (int) $f['id'] . '|légende]" hidden>Insérer</button>' : '', '<label class="case"><input type="checkbox" name="retirer[]" value="', (int) $f['id'], '"> <span>Retirer</span></label></div></li>';
    }
    echo '</ul></fieldset>';
}
echo '<label class="champ large"><span>Ajouter des fichiers</span><input type="file" name="fichiers[]" multiple accept=".pdf,.png,.jpg,.jpeg,.webp,.gif"><small>PDF ou images, ', taille_lisible(taille_max_fichier()), ' au plus. Une image s’affiche en fin de document, ou à l’endroit où tu écris <code>[image:nom-du-fichier.png|légende]</code>.</small></label>';
if (est_officier()) {
    echo case_a_cocher('reserve_officiers', 'Réserver ce document aux officiers', $d['reserve_officiers']);
}
echo '<div class="large boutons"><button class="btn primary">Enregistrer</button>', bouton($original['id'] ? url('document', ['id' => $original['id']]) : url('documents'), 'Annuler'), '</div></form>';
fin();
