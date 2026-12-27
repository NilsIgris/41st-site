<?php
if (!defined('SITE41')) { http_response_code(404); exit; }

if (!sans_droits()) {
    rediriger(url('accueil'));
}
debut('Compte en attente', 'Inscription', 'Ton compte est créé, mais il ne donne encore aucun accès. Un officier supérieur ou un membre du staff doit l’ouvrir.',
    bouton(url('attente'), 'Actualiser', 'primary') . bouton(url('mot-de-passe'), 'Changer de mot de passe'));
echo '<section class="texte"><dl><div><dt>Identifiant de connexion</dt><dd class="code">', h($u['compte']['identifiant']), '</dd></div><div><dt>Nom en jeu</dt><dd>', h($u['compte']['nom'] ?: 'Non renseigné'), '</dd></div><div><dt>Inscription</dt><dd>',
    h(date_heure_fr($u['compte']['cree_le'])), '</dd></div></dl></section><p class="espace muted">Préviens un officier supérieur en jeu ou sur Discord : il doit vérifier que c’est bien toi avant d’ouvrir le compte.</p>';
fin();
