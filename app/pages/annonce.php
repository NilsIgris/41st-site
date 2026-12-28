<?php
if (!defined('SITE41')) { http_response_code(404); exit; }

exiger(est_grade());
if (param('type') === 'medaille') {
    $x = ligne('SELECT d.*, m.nom, m.classe, m.icone FROM {decorations} d JOIN {medailles} m ON m.id = d.medaille_id WHERE d.id = ? AND d.le IS NOT NULL', [param_id()]);
    $m = $x ? membre((int) $x['membre_id']) : null;
    $texte = $x ? annonce_medaille($x, $m) : '';
} else {
    $x = ligne("SELECT * FROM {promotions} WHERE id = ? AND type = 'promotion'", [param_id()]);
    $m = $x ? membre((int) $x['membre_id']) : null;
    $texte = $x ? annonce_promotion($x, $m) : '';
}
if (!$x) {
    throw new Introuvable('Cette annonce n’existe pas ou plus.');
}
debut('Annonce à copier', 'Discord', 'Copie ce message et colle-le dans le salon de ton choix. Le site n’envoie rien sur Discord.');
echo '<div class="annonce">', param('type') === 'medaille' ? '<div class="annonce-tete">' . insigne($x, 84) . '<div><h2>' . h($x['nom']) . '</h2><p>' . h(designation($m, true)) . '</p></div></div>' : '', '<textarea id="annonce" rows="11" readonly aria-label="Texte de l’annonce">', "\n", h($texte), '</textarea><div class="boutons"><button type="button" class="btn primary" data-copier="annonce" hidden>Copier le message</button>',
    bouton(url('membre', ['id' => $m['id']]), 'Voir la fiche'), bouton(url(param('type') === 'medaille' ? 'medailles' : 'promotions'), param('type') === 'medaille' ? 'Médailles' : 'Promotions'), '</div></div>';
fin();
