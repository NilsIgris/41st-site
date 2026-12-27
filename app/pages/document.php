<?php
if (!defined('SITE41')) { http_response_code(404); exit; }

$d = ligne('SELECT d.*, s.nom AS specialite FROM {documents} d LEFT JOIN {specialites} s ON s.id = d.specialite_id WHERE d.id = ?', [param_id()]);
if (!$d || !peut_voir_document($d)) {
    throw new Introuvable('Ce document n’existe pas, ou il est réservé.');
}
$id = (int) $d['id'];
$supprime = $d['supprime_le'] !== null;
if (est_post()) {
    $action = champ('action');
    if ($action === 'supprimer') {
        exiger(peut_supprimer_document($d));
        transaction(static function () use ($id, $d) {
            modifier('documents', $id, ['supprime_le' => maintenant(), 'supprime_nom' => nom_utilisateur()]);
            journal('Document supprimé', $d['titre'], 'Mis à la corbeille');
        });
        message('ok', 'Le document est à la corbeille. Un administrateur peut le restaurer.');
        rediriger(url('documents', ['spe' => (int) $d['specialite_id']]));
    }
    if ($action === 'observer') {
        exiger(peut_observer() && !$supprime);
        $t = champ('texte', 3000);
        if ($t === '') {
            throw new ErreurMetier('Écris ton observation avant de l’envoyer.');
        }
        inserer('observations', ['document_id' => $id, 'auteur_nom' => nom_utilisateur(), 'texte' => $t, 'cree_le' => maintenant()]);
        journal('Observation ajoutée', $d['titre']);
        message('ok', 'Ton observation est transmise aux responsables du document.');
    } elseif ($action === 'traiter') {
        exiger(peut_modifier_document($d));
        q('UPDATE {observations} SET traitee = 1, traite_nom = ? WHERE id = ? AND document_id = ?', [nom_utilisateur(), (int) champ_id('observation'), $id]);
        message('ok', 'L’observation est marquée comme traitée.');
    }
    rediriger(url('document', ['id' => $id]));
}
$fichiers = fichiers_de($id);
$corps = mettre_en_forme($d['corps'], $fichiers, $places);
$pdf = array_values(array_filter($fichiers, static fn($f) => $f['mime'] === 'application/pdf'));
$images = array_filter($fichiers, static fn($f) => $f['mime'] !== 'application/pdf' && !in_array((int) $f['id'], $places, true));
debut($d['titre'], $d['specialite'] ?? 'Légion', 'Modifié le ' . date_heure_fr($d['maj_le']) . ' par ' . $d['maj_nom'] . ($d['reserve_officiers'] ? '. Réservé aux officiers.' : '.'),
    bouton(url('documents', ['spe' => (int) $d['specialite_id']]), 'Retour') . (peut_modifier_document($d) ? bouton(url('document-edition', ['id' => $id]), 'Modifier', 'primary') : ''));
if ($supprime) {
    echo '<p class="message erreur">Ce document est à la corbeille.</p>';
}
if ($pdf) {
    echo '<ul class="pieces">';
    foreach ($pdf as $f) {
        echo '<li><a href="fichier.php?id=', (int) $f['id'], '" target="_blank" rel="noopener">', h($f['nom']), '</a> <small>PDF, ', taille_lisible((int) $f['taille']), '</small></li>';
    }
    echo '</ul>';
}
preg_match_all('/^##\s+(.+)$/mu', $d['corps'], $sections);
if (count($sections[1]) > 2) {
    $n = 0;
    $corps = preg_replace_callback('/<h3>/', static function () use (&$n) {
        return '<h3 id="s' . (++$n) . '">';
    }, $corps);
    echo '<nav class="sommaire" aria-label="Sommaire"><strong>Sommaire</strong><ol>';
    foreach ($sections[1] as $i => $t) {
        echo '<li><a href="#s', $i + 1, '">', texte_ligne($t), '</a></li>';
    }
    echo '</ol></nav>';
}
echo '<article class="dbody">', $corps, '</article>';
if (trim($d['corps']) === '' && $pdf) {
    echo '<iframe class="apercu" src="fichier.php?id=', (int) $pdf[0]['id'], '" title="', h($pdf[0]['nom']), '"></iframe>';
}
if ($images) {
    echo '<div class="galerie">';
    foreach ($images as $f) {
        echo '<figure><a href="fichier.php?id=', (int) $f['id'], '" target="_blank" rel="noopener"><img src="fichier.php?id=', (int) $f['id'], '" alt="', h($f['nom']), '" loading="lazy"></a><figcaption>', h($f['nom']), '</figcaption></figure>';
    }
    echo '</div>';
}
if (est_grade()) {
    $obs = lignes('SELECT * FROM {observations} WHERE document_id = ? ORDER BY traitee, id DESC', [$id]);
    if ($obs || (peut_observer() && !$supprime)) {
        echo '<section class="texte espace"><h2>Observations</h2><p class="muted">Droit de regard des Brigades spéciales (art. 16). En cas de désaccord, l’état-major arbitre.</p>';
        foreach ($obs as $o) {
            echo '<div class="pcard"><p>', nl2br(h($o['texte'])), '</p><p class="muted">', h($o['auteur_nom']), ', le ', h(date_fr($o['cree_le'])), $o['traitee'] ? '. Traitée par ' . h($o['traite_nom']) . '.' : '', '</p>';
            if (!$o['traitee'] && peut_modifier_document($d)) {
                echo '<form method="post">', champ_jeton(), '<input type="hidden" name="action" value="traiter"><input type="hidden" name="observation" value="', (int) $o['id'], '"><button class="btn">Marquer comme traitée</button></form>';
            }
            echo '</div>';
        }
        if (peut_observer() && !$supprime) {
            echo '<form method="post" class="formulaire">', champ_jeton(), '<input type="hidden" name="action" value="observer">', zone('texte', 'Nouvelle observation', '', 3, 3000, true), '<div class="large"><button class="btn">Envoyer l’observation</button></div></form>';
        }
        echo '</section>';
    }
}
if (peut_supprimer_document($d)) {
    echo '<div class="espace">', confirmer('Supprimer le document', 'Le document quitte la rubrique et passe à la corbeille.', ['action' => 'supprimer'], 'Supprimer'), '</div>';
}
fin();
