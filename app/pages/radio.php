<?php
if (!defined('SITE41')) { http_response_code(404); exit; }

$rub = [];
foreach (lignes('SELECT * FROM {codes_radio} ORDER BY ordre, id') as $c) {
    $rub[$c['rubrique']][] = $c;
}
debut('Codes radio', 'Transmissions', 'Les codes à utiliser sur les fréquences de la légion, et l’alphabet militaire pour épeler un nom ou un matricule.',
    a_droit('contenu') ? bouton(url('referentiel', ['t' => 'codes_radio']), 'Modifier les codes') : '');
echo '<div class="radio">';
foreach ($rub as $nom => $codes) {
    // Une rubrique dont tous les codes font une lettre s'affiche en alphabet.
    if (!array_filter($codes, static fn($c) => mb_strlen($c['code']) > 1)) {
        echo '<section class="pleine"><h2>', h($nom), '</h2><div class="alpha">';
        foreach ($codes as $c) {
            echo '<div class="al"><b>', h($c['code']), '</b><span>', h($c['signification']), $c['prononciation'] !== '' ? '<small>' . h($c['prononciation']) . '</small>' : '', '</span></div>';
        }
        echo '</div><p class="muted note">Orthographe officielle de l’OTAN et de l’aviation civile (OACI). « Alfa » avec un f et « Juliett » avec deux t sont voulus, pour que tout le monde les prononce pareil. En dessous, la prononciation : la syllabe en majuscules est accentuée.</p></section>';
        continue;
    }
    echo '<section><h2>', h($nom), '</h2><div class="scroll"><table><thead><tr><th>Code</th><th>Signification</th></tr></thead><tbody>';
    foreach ($codes as $c) {
        echo '<tr><td class="grade">', h($c['code']), '</td><td>', h($c['signification']), '</td></tr>';
    }
    echo '</tbody></table></div></section>';
}
echo '</div>';
fin();
