<?php
if (!defined('SITE41')) { http_response_code(404); exit; }

exiger(peut_voir_blacklist());
$l = lignes('SELECT * FROM {blacklist} ORDER BY nom');
debut('Blacklist', 'Réservé à partir de sous-officier', 'Les personnes à ne pas recruter dans la 41st. ' . pluriel(count($l), 'entrée', 'entrées') . '.',
    a_droit('blacklist_gerer') ? bouton(url('referentiel', ['t' => 'blacklist', 'id' => 'nouveau']), 'Ajouter', 'primary') : '');
if (!$l) {
    echo '<p class="vide">La liste est vide.</p>';
    fin();
    return;
}
echo '<div class="filtres"><label class="champ"><span>Rechercher</span><input type="search" data-filtre="noirs" placeholder="Nom, matricule ou Steam ID"></label></div>',
    '<div class="scroll"><table id="noirs" class="cartes"><thead><tr><th>Nom ou matricule</th><th>Steam ID</th><th>Motif</th>', a_droit('blacklist_gerer') ? '<th></th>' : '', '</tr></thead><tbody>';
foreach ($l as $x) {
    echo '<tr><td><strong>', h($x['nom']), '</strong></td><td class="code">', h($x['steam64']), $x['steam64'] !== '' && $x['steam0'] !== '' ? '<br>' : '', h($x['steam0']), '</td><td>', h($x['motif']), '</td>',
        a_droit('blacklist_gerer') ? '<td>' . bouton(url('referentiel', ['t' => 'blacklist', 'id' => $x['id']]), 'Modifier') . '</td>' : '', '</tr>';
}
echo '</tbody></table></div><p class="vide" id="noirs-vide" hidden>Aucune entrée ne correspond.</p>';
fin();
