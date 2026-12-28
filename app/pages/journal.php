<?php
if (!defined('SITE41')) { http_response_code(404); exit; }

exiger(est_admin());
$n = 60;
$page = max(1, (int) param('page'));
$q = param('q');
$ou = $q === '' ? '' : ' WHERE nom LIKE ? OR action LIKE ? OR objet LIKE ? OR detail LIKE ?';
$v = $q === '' ? [] : array_fill(0, 4, '%' . addcslashes($q, '%_\\') . '%');
$total = (int) valeur('SELECT COUNT(*) FROM {journal}' . $ou, $v);
$l = lignes('SELECT * FROM {journal}' . $ou . ' ORDER BY id DESC LIMIT ' . $n . ' OFFSET ' . (($page - 1) * $n), $v);
debut('Journal', 'Administration', pluriel($total, 'action enregistrée', 'actions enregistrées') . '.', bouton(url('admin'), 'Retour'));
echo '<form method="get" class="filtres"><input type="hidden" name="p" value="journal"><label class="champ"><span>Rechercher</span><input type="search" name="q" value="', h($q), '"></label><button class="btn">Rechercher</button></form>';
echo $l ? '<div class="scroll"><table class="cartes"><thead><tr><th>Date</th><th>Auteur</th><th>Action</th><th>Objet</th><th>Détail</th></tr></thead><tbody>' : '<p class="vide">Rien à afficher.</p>';
foreach ($l as $x) {
    echo '<tr><td class="nb">', h(date('d/m/Y H:i', strtotime($x['le']))), '</td><td>', h($x['nom']), '</td><td>', h($x['action']), '</td><td>', h($x['objet']), '</td><td class="petit">', h($x['detail']), '</td></tr>';
}
echo $l ? '</tbody></table></div>' : '';
if ($total > $n) {
    echo '<p class="pages">', $page > 1 ? bouton(url('journal', ['page' => $page - 1, 'q' => $q]), 'Plus récentes') : '', $page * $n < $total ? bouton(url('journal', ['page' => $page + 1, 'q' => $q]), 'Plus anciennes') : '', '</p>';
}
fin();
