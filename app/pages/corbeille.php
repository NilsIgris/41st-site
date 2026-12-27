<?php
if (!defined('SITE41')) { http_response_code(404); exit; }

exiger(est_admin());
if (est_post()) {
    $d = ligne('SELECT * FROM {documents} WHERE id = ? AND supprime_le IS NOT NULL', [(int) champ_id('document')]);
    if ($d && champ('action') === 'restaurer') {
        modifier('documents', (int) $d['id'], ['supprime_le' => null, 'supprime_nom' => '']);
        journal('Document restauré', $d['titre']);
        message('ok', 'Le document est de retour dans sa rubrique.');
    } elseif ($d && champ('action') === 'effacer') {
        $f = fichiers_de((int) $d['id']);
        supprimer('documents', (int) $d['id']);
        effacer_du_disque($f);
        journal('Document effacé', $d['titre'], 'Effacé définitivement');
        message('ok', 'Le document est effacé définitivement.');
    }
    rediriger(url('corbeille'));
}
$l = lignes('SELECT d.*, s.nom AS specialite FROM {documents} d LEFT JOIN {specialites} s ON s.id = d.specialite_id WHERE d.supprime_le IS NOT NULL ORDER BY d.supprime_le DESC');
debut('Corbeille', 'Documents', 'Les documents supprimés restent ici jusqu’à leur effacement.', bouton(url('documents'), 'Retour'));
echo $l ? '<ul class="simple">' : '<p class="vide">La corbeille est vide.</p>';
foreach ($l as $d) {
    echo '<li><div><strong><a href="', url('document', ['id' => $d['id']]), '">', h($d['titre']), '</a></strong><small>', h($d['specialite'] ?? 'Légion'), ' · supprimé le ', h(date_fr($d['supprime_le'])), ' par ', h($d['supprime_nom']), '</small></div><div class="ligne-actions"><form method="post">', champ_jeton(),
        '<input type="hidden" name="action" value="restaurer"><input type="hidden" name="document" value="', (int) $d['id'], '"><button class="btn">Restaurer</button></form>',
        confirmer('Effacer', 'Le texte et ses fichiers sont effacés du serveur. Il n’y a pas de retour possible.', ['action' => 'effacer', 'document' => $d['id']], 'Effacer définitivement'), '</div></li>';
}
echo $l ? '</ul>' : '';
fin();
