<?php
if (!defined('SITE41')) { http_response_code(404); exit; }

exiger(est_admin());
debut('Administration', 'Officiers supérieurs et staff', 'Les comptes, les listes et les textes du site.');
$groupes = [
    'Accès' => [['Comptes', 'Créer un accès, réinitialiser un mot de passe, donner le rôle Staff.', url('comptes')], ['Journal', 'Qui a modifié quoi, et quand.', url('journal')], ['Données privées', 'Importer les Steam ID et la blacklist depuis un fichier.', url('import')]],
    'Légion' => [['Unités', 'Compagnies, sections et détachements.', url('referentiel', ['t' => 'unites'])], ['Postes', 'Tous les postes de l’organigramme.', url('referentiel', ['t' => 'postes'])],
        ['Réserve', 'Absences prolongées.', url('referentiel', ['t' => 'reserves'])], ['Blacklist', 'Personnes à ne pas recruter.', url('blacklist')]],
    'Listes' => [['Grades', 'Ordre et niveau de droits de chaque grade.', url('referentiel', ['t' => 'grades'])], ['Spécialités', 'Aussi utilisées comme rubriques de documents.', url('referentiel', ['t' => 'specialites'])],
        ['Marqueurs', 'Absence, promotion interdite, etc.', url('referentiel', ['t' => 'marqueurs'])], ['Médailles', 'Noms, classes et descriptions.', url('referentiel', ['t' => 'medailles'])]],
    'Contenu' => [['Textes', 'Accueil et page Organisation.', url('referentiel', ['t' => 'blocs'])], ['Fiches de poste', 'La page Postes.', url('referentiel', ['t' => 'fiches_poste'])],
        ['Codes radio', 'Codes 10-x et alphabet.', url('referentiel', ['t' => 'codes_radio'])], ['Corbeille', 'Documents supprimés.', url('corbeille')]],
];
foreach ($groupes as $nom => $l) {
    echo '<section class="groupe"><h2 class="group-title">', h($nom), '</h2><div class="tiles">';
    foreach ($l as [$t, $d, $a]) {
        echo '<a class="tile" href="', h($a), '"><h3>', h($t), '</h3><span>', h($d), '</span></a>';
    }
    echo '</div></section>';
}
fin();
