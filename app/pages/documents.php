<?php
if (!defined('SITE41')) { http_response_code(404); exit; }

$spes = specialites();
$rubriques = rubriques_documents();
$compte = [];
foreach (lignes('SELECT COALESCE(specialite_id, 0) AS s, COUNT(*) AS n FROM {documents} WHERE supprime_le IS NULL' . (est_officier() ? '' : ' AND reserve_officiers = 0') . ' GROUP BY COALESCE(specialite_id, 0)') as $l) {
    $compte[(int) $l['s']] = (int) $l['n'];
}
$onglets = [0 => 'Légion'];
foreach ($spes as $id => $s) {
    if ($s['documents'] || !empty($compte[$id])) {
        $onglets[$id] = $s['nom'];
    }
}
$choix = param('spe');
$choix = ctype_digit($choix) && isset($onglets[(int) $choix]) ? (int) $choix : null;
$q = param('q');
$l = lignes('SELECT d.*, s.nom AS specialite, (SELECT COUNT(*) FROM {fichiers} f WHERE f.document_id = d.id) AS nb,
        (SELECT COUNT(*) FROM {observations} o WHERE o.document_id = d.id AND o.traitee = 0) AS obs
    FROM {documents} d LEFT JOIN {specialites} s ON s.id = d.specialite_id WHERE d.supprime_le IS NULL ORDER BY s.ordre, d.titre');
$l = array_filter($l, static fn($d) => peut_voir_document($d) && ($choix === null || (int) $d['specialite_id'] === $choix) && ($q === '' || mb_stripos($d['titre'] . ' ' . $d['corps'], $q) !== false));
$ajout = $choix !== null ? in_array($choix, $rubriques, true) : (bool) $rubriques;
debut('Documents', 'Textes de la légion', $rubriques ? 'Tu peux ajouter des documents dans : ' . implode(', ', array_map(static fn($r) => $onglets[$r] ?? '', $rubriques)) . '.' : 'Les textes de la légion et les manuels de chaque spécialité.',
    ($ajout ? bouton(url('document-edition', $choix !== null ? ['spe' => $choix] : []), 'Ajouter un document', 'primary') : '') . (est_admin() ? bouton(url('corbeille'), 'Corbeille') : ''));
echo '<nav class="chips" aria-label="Spécialités"><a class="chip"', $choix === null ? ' aria-current="true"' : '', ' href="', url('documents'), '">Tout</a>';
foreach ($onglets as $id => $nom) {
    echo '<a class="chip"', $choix === $id ? ' aria-current="true"' : '', ' href="', url('documents', ['spe' => $id]), '">', h($nom), !empty($compte[$id]) ? ' <small>' . $compte[$id] . '</small>' : '', '</a>';
}
echo '</nav><form method="get" class="filtres"><input type="hidden" name="p" value="documents">', $choix !== null ? '<input type="hidden" name="spe" value="' . $choix . '">' : '',
    '<label class="champ"><span>Rechercher dans les textes</span><input type="search" name="q" value="', h($q), '"></label><button class="btn">Rechercher</button></form>';
echo $l ? '<div class="dlist">' : '<p class="vide">Aucun document' . ($q !== '' ? ' ne contient « ' . h($q) . ' »' : ' dans cette rubrique') . '.</p>';
foreach ($l as $d) {
    echo '<a class="docrow" href="', url('document', ['id' => $d['id']]), '"><b>', h($d['titre']), '</b><span class="muted">', h($d['specialite'] ?? 'Légion'), ' · modifié le ', h(date_fr($d['maj_le'])), ' par ', h($d['maj_nom']),
        $d['nb'] ? ' · ' . pluriel((int) $d['nb'], 'fichier', 'fichiers') : '', '</span>', $d['reserve_officiers'] ? pastille('Officiers', 'attention') : '', $d['obs'] && est_grade() ? pastille(pluriel((int) $d['obs'], 'observation', 'observations'), 'neutre') : '', '</a>';
}
echo $l ? '</div>' : '';
fin();
