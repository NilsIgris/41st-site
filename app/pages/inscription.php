<?php
if (!defined('SITE41')) { http_response_code(404); exit; }

const INSCRIPTIONS_MAX = 100; // comptes en attente au plus, contre les inscriptions en masse

if ($u) {
    rediriger(url('accueil'));
}
$erreur = '';
if (est_post()) {
    $lu = static fn($k) => is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
    try {
        // Champ invisible : seul un robot le remplit.
        if ($lu('site') !== '') {
            throw new ErreurMetier('Inscription refusée.');
        }
        $matricule = champ('matricule', 20);
        $nom = champ('nom', 60);
        if ($matricule !== '' && !preg_match('/^\d[\d\s.\-]*$/', $matricule)) {
            throw new ErreurMetier('Le matricule ne contient que des chiffres, avec ou sans tiret.');
        }
        if ($nom === '') {
            throw new ErreurMetier('Indique ton nom en jeu.');
        }
        $identifiant = normaliser_identifiant($matricule !== '' ? $matricule : $nom);
        if ($identifiant === '') {
            throw new ErreurMetier('Indique un matricule ou un nom valide.');
        }
        verifier_nouveau_mdp($lu('mdp'), $lu('mdp2'), $identifiant);

        $cle = hash('sha256', 'inscription|' . ($_SERVER['REMOTE_ADDR'] ?? ''));
        q('DELETE FROM {tentatives} WHERE le < ?', [time() - FENETRE_TENTATIVES]);
        if ((int) valeur('SELECT COUNT(*) FROM {tentatives} WHERE cle = ?', [$cle]) >= 5) {
            throw new ErreurMetier('Trop d’inscriptions depuis cette connexion. Réessaie dans 15 minutes.');
        }
        inserer('tentatives', ['cle' => $cle, 'le' => time()]);
        if (inscriptions_en_attente() >= INSCRIPTIONS_MAX) {
            throw new ErreurMetier('Trop d’inscriptions sont en attente. Préviens un officier supérieur.');
        }
        try {
            transaction(static function () use ($identifiant, $nom, $lu) {
                inserer('comptes', ['identifiant' => $identifiant, 'nom' => $nom, 'mot_de_passe' => password_hash($lu('mdp'), PASSWORD_DEFAULT), 'doit_changer' => 0, 'cree_le' => maintenant()]);
                journal('Inscription', $identifiant . ' ' . $nom, 'En attente de droits');
            });
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new ErreurMetier('Il existe déjà un compte pour ' . ($matricule !== '' ? 'ce matricule' : 'ce nom') . '. S’il est à toi, demande un nouveau mot de passe à un officier supérieur ou au staff.');
            }
            throw $e;
        }
        connecter($identifiant, $lu('mdp'));
        rediriger(url('attente'));
    } catch (ErreurMetier $e) {
        $erreur = $e->getMessage();
    }
}
debut('Créer un compte', '', '', '', true);
?>
<div class="connexion">
<div class="connexion-tete"><img src="assets/img/logo-41.png" alt="" width="150" height="150"><h1>Créer un compte</h1><p>Un administrateur l’ouvrira après vérification.</p></div>
<form method="post" class="connexion-form"><?= champ_jeton() ?>
<?php if ($erreur !== ''): ?><p class="message erreur" role="alert"><?= h($erreur) ?></p><?php endif ?>
<?= saisie('matricule', 'Matricule', champ('matricule', 20), ['autofocus' => 1, 'autocomplete' => 'username', 'maxlength' => 20, 'placeholder' => '55-50', 'aide' => 'Il te servira à te connecter. Laisse vide si tu n’en as pas (Jedi).'])
    . saisie('nom', 'Nom en jeu', champ('nom', 60), ['required' => 1, 'maxlength' => 60, 'autocomplete' => 'off'])
    . saisie('mdp', 'Mot de passe', '', ['type' => 'password', 'required' => 1, 'minlength' => MDP_MIN, 'autocomplete' => 'new-password', 'aide' => MDP_MIN . ' caractères au moins.'])
    . saisie('mdp2', 'Confirme le mot de passe', '', ['type' => 'password', 'required' => 1, 'autocomplete' => 'new-password']) ?>
<label class="piege" aria-hidden="true">Ne pas remplir<input type="text" name="site" tabindex="-1" autocomplete="off"></label>
<button class="btn primary">Créer mon compte</button>
<p class="muted">Tu as déjà un compte ? <a href="<?= url('connexion') ?>">Se connecter</a></p>
</form></div>
<?php fin();
