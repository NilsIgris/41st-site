<?php
if (!defined('SITE41')) { http_response_code(404); exit; }

$erreur = '';
$oblige = (bool) $u['compte']['doit_changer'];
if (est_post()) {
    $lu = static fn($k) => is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
    try {
        if (!password_verify($lu('actuel'), $u['compte']['mot_de_passe'])) {
            throw new ErreurMetier('Le mot de passe actuel est incorrect.');
        }
        verifier_nouveau_mdp($lu('mdp'), $lu('mdp2'), $u['compte']['identifiant']);
        if (hash_equals($lu('actuel'), $lu('mdp'))) {
            throw new ErreurMetier('Choisis un mot de passe différent de l’actuel.');
        }
        $version = (int) $u['compte']['jeton_session'] + 1; // ferme les autres sessions ouvertes
        modifier('comptes', (int) $u['compte']['id'], ['mot_de_passe' => password_hash($lu('mdp'), PASSWORD_DEFAULT), 'doit_changer' => 0, 'jeton_session' => $version]);
        $_SESSION['version'] = $version;
        session_regenerate_id(true);
        journal('Mot de passe changé', $u['compte']['identifiant']);
        message('ok', 'Ton mot de passe est changé.');
        rediriger(url('accueil'));
    } catch (ErreurMetier $e) {
        $erreur = $e->getMessage();
    }
}
debut($oblige ? 'Choisis ton mot de passe' : 'Changer de mot de passe', 'Compte ' . $u['compte']['identifiant'], $oblige ? 'Ton mot de passe actuel est provisoire. Choisis le tien pour ouvrir le site.' : '');
if ($erreur !== '') {
    echo '<p class="message erreur" role="alert">', h($erreur), '</p>';
}
echo '<form method="post" class="formulaire etroit">', champ_jeton(),
    saisie('actuel', $oblige ? 'Mot de passe provisoire' : 'Mot de passe actuel', '', ['type' => 'password', 'required' => 1, 'autocomplete' => 'current-password']),
    saisie('mdp', 'Nouveau mot de passe', '', ['type' => 'password', 'required' => 1, 'minlength' => MDP_MIN, 'autocomplete' => 'new-password', 'aide' => MDP_MIN . ' caractères au moins.']),
    saisie('mdp2', 'Confirme le nouveau mot de passe', '', ['type' => 'password', 'required' => 1, 'autocomplete' => 'new-password']),
    '<div class="large"><button class="btn primary">Enregistrer</button></div></form>';
if ($oblige) {
    echo '<form method="post" action="', url('deconnexion'), '">', champ_jeton(), '<button class="lien sombre">Se déconnecter</button></form>';
}
fin();
