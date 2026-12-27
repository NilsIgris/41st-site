<?php
if (!defined('SITE41')) { http_response_code(404); exit; }

$modif = static fn(array $b) => est_admin() ? ' <a class="mini" href="' . url('referentiel', ['t' => 'blocs', 'id' => $b['id']]) . '">Modifier</a>' : '';
$intro = bloc('accueil_intro');
debut('Accueil', '', '', '', true);
?>
<div class="hero"><div class="wrap"><div>
<div class="kicker">Nexus Community · Guide des recrues</div>
<h1>41st Légion d’Élite</h1>
<div class="hero-texte"><?= mettre_en_forme($intro['contenu']) . $modif($intro) ?></div>
</div><img src="assets/img/logo-41.png" alt="Emblème de la 41st Légion d’Élite" width="260" height="260"></div></div>
<div class="wrap view">
<?php
afficher_messages();
if ($u['membre']) {
    $attente = peut_proposer() ? (int) valeur("SELECT COUNT(*) FROM {propositions} WHERE statut = 'attente'") : 0;
    echo '<section class="fiche-courte"><div><div class="kicker">Ma fiche</div><h2>', h(nom_utilisateur()), '</h2><p>', h(libelle_postes($u['postes']) ?: 'Aucun poste dans l’organigramme'), '</p></div><div class="actions">',
        bouton(url('membre', ['id' => $u['membre']['id']]), 'Voir ma fiche', 'primary'),
        $attente ? bouton(url('propositions'), pluriel($attente, 'proposition en attente', 'propositions en attente')) : '', '</div></section>';
}
if (est_admin() && ($n = inscriptions_en_attente())) {
    echo '<div class="bandeau"><p>', pluriel($n, 'inscription', 'inscriptions'), ' à traiter.</p>', bouton(url('comptes'), 'Traiter'), '</div>';
}
$tuiles = ['organisation' => ['Organisation', 'Qui commande quoi, avec les noms.'], 'postes' => ['Postes', 'Ce que chacun fait, et ce qu’il n’a pas le droit de faire.'],
    'documents' => ['Documents', 'Les textes et les manuels de spécialité.'], 'effectif' => ['Effectif', 'Le registre des membres, avec recherche.'],
    'medailles' => ['Médailles', 'Les distinctions et leurs récipiendaires.'], 'radio' => ['Radio', 'Codes 10-x et alphabet militaire.']];
echo '<div class="tiles">';
foreach ($tuiles as $p => [$t, $d]) {
    echo '<a class="tile" href="', url($p), '"><h3>', h($t), '</h3><span>', h($d), '</span></a>';
}
echo '</div><div class="deux-col">';
foreach (['accueil_attendu', 'accueil_regles'] as $cle) {
    $b = bloc($cle);
    echo '<section class="texte"><h2>', h($b['titre']), '</h2>', mettre_en_forme($b['contenu']), $modif($b), '</section>';
}
echo '</div></div>';
fin();
