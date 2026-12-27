<?php
if (!defined('SITE41')) { http_response_code(404); exit; }

if ($u) {
    rediriger(url('accueil'));
}
$erreur = '';
if (est_post()) {
    try {
        connecter(champ('identifiant', 60), is_string($_POST['mdp'] ?? null) ? $_POST['mdp'] : '');
        rediriger(url('accueil'));
    } catch (ErreurMetier $e) {
        $erreur = $e->getMessage();
    }
}
debut('Connexion', '', '', '', true);
?>
<div class="connexion">
<div class="connexion-tete"><img src="assets/img/logo-41.png" alt="" width="150" height="150"><h1>41st Légion d’Élite</h1><p>Voir et savoir pour la gloire</p></div>
<form method="post" class="connexion-form"><?= champ_jeton() ?>
<?php afficher_messages(); if ($erreur !== ''): ?><p class="message erreur" role="alert"><?= h($erreur) ?></p><?php endif ?>
<?= saisie('identifiant', 'Matricule', champ('identifiant', 60), ['required' => 1, 'autofocus' => 1, 'autocomplete' => 'username', 'maxlength' => 60, 'placeholder' => '55-50']) ?>
<?= saisie('mdp', 'Mot de passe', '', ['type' => 'password', 'required' => 1, 'autocomplete' => 'current-password']) ?>
<button class="btn primary">Se connecter</button>
<a class="btn" href="<?= url('inscription') ?>">Créer un compte</a>
<p class="muted">Mot de passe oublié ? Demande à un officier supérieur ou à un membre du staff.</p>
</form></div>
<?php fin();
