<?php
if (!defined('SITE41')) { http_response_code(404); exit; }

$rub = [];
foreach (lignes('SELECT * FROM {fiches_poste} ORDER BY ordre, id') as $f) {
    $rub[$f['rubrique']][] = $f;
}
debut('Les postes', 'Titres II à V', 'Ce que chaque poste fait, et jusqu’où va son autorité. Utile pour savoir à qui parler.',
    a_droit('contenu') ? bouton(url('referentiel', ['t' => 'fiches_poste', 'id' => 'nouveau']), 'Ajouter une fiche') : '');
foreach ($rub as $nom => $fiches) {
    echo '<section class="groupe"><h2 class="group-title">', h($nom), '</h2><div class="roles">';
    foreach ($fiches as $f) {
        $points = implode("\n", array_map(static fn($l) => '- ' . preg_replace('/^[-•]\s*/u', '', trim($l)), array_filter(explode("\n", $f['points']), 'trim')));
        echo '<article class="role"><span class="tag">', h($f['etiquette']), '</span><h3>', h($f['titre']), a_droit('contenu') ? crayon(url('referentiel', ['t' => 'fiches_poste', 'id' => $f['id']]), 'Modifier la fiche ' . $f['titre']) : '', '</h3>', mettre_en_forme($f['intro']), mettre_en_forme($points), '</article>';
    }
    echo '</div></section>';
}
$b = bloc('postes_exemple');
echo '<div class="encadre">', mettre_en_forme($b['contenu']), a_droit('contenu') ? '<a class="mini" href="' . url('referentiel', ['t' => 'blocs', 'id' => $b['id']]) . '">Modifier</a>' : '', '</div>';
fin();
