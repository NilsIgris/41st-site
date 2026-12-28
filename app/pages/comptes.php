<?php
if (!defined('SITE41')) { http_response_code(404); exit; }

exiger(est_admin());
$moi = (int) $u['compte']['id'];
if (est_post()) {
    $action = champ('action');
    $creer = static function (array $m) : ?array {
        $ident = identifiant_membre($m);
        if ($ident === '' || valeur('SELECT id FROM {comptes} WHERE identifiant = ?', [$ident])) {
            return null;
        }
        $mdp = mot_de_passe_provisoire();
        inserer('comptes', ['identifiant' => $ident, 'membre_id' => $m['id'], 'mot_de_passe' => password_hash($mdp, PASSWORD_DEFAULT), 'cree_le' => maintenant()]);
        journal('Compte créé', designation($m, true));
        return [designation($m, true), $ident, $mdp];
    };
    $nouveaux = [];
    if ($action === 'creer') {
        $m = membre_ou_erreur((int) champ_id('membre'));
        if ($m['ancien'] || valeur('SELECT id FROM {comptes} WHERE membre_id = ?', [$m['id']])) {
            throw new ErreurMetier('Ce membre a déjà un compte ou a quitté la légion.');
        }
        $n = $creer($m);
        if (!$n) {
            throw new ErreurMetier('L’identifiant ' . identifiant_membre($m) . ' est déjà pris. Regarde dans les inscriptions à traiter.');
        }
        $nouveaux[] = $n;
    } elseif ($action === 'creer_tous') {
        $sautes = [];
        foreach (lignes(SQL_MEMBRES . ' WHERE m.ancien = 0 AND NOT EXISTS (SELECT 1 FROM {comptes} c WHERE c.membre_id = m.id) ORDER BY g.ordre, m.nom') as $m) {
            $n = $creer($m);
            if ($n) {
                $nouveaux[] = $n;
            } else {
                $sautes[] = designation($m);
            }
        }
        if ($sautes) {
            message('erreur', 'Compte non créé, car l’identifiant est déjà pris (peut-être par une inscription à traiter) : ' . implode(', ', $sautes) . '.');
        }
    } elseif ($action === 'creer_staff') {
        $nom = champ('nom', 60);
        $ident = normaliser_identifiant($nom);
        if ($ident === '') {
            throw new ErreurMetier('Indique un nom pour ce compte.');
        }
        if (valeur('SELECT id FROM {comptes} WHERE identifiant = ?', [$ident])) {
            throw new ErreurMetier('L’identifiant ' . $ident . ' est déjà utilisé.');
        }
        $mdp = mot_de_passe_provisoire();
        inserer('comptes', ['identifiant' => $ident, 'nom' => $nom, 'staff' => 1, 'mot_de_passe' => password_hash($mdp, PASSWORD_DEFAULT), 'cree_le' => maintenant()]);
        journal('Compte Staff créé', $nom);
        $nouveaux[] = [$nom . ' (Staff)', $ident, $mdp];
    } elseif ($action === 'relier') {
        $mid = champ_id('membre');
        if (!$mid) {
            throw new ErreurMetier('Choisis la fiche à relier.');
        }
        $ident = transaction(static fn() => relier_compte((int) champ_id('compte'), $mid));
        $m = membre($mid);
        message('ok', designation($m, true) . ' a maintenant les droits de son grade : ' . ROLES[role_de(['compte' => ['staff' => 0], 'membre' => $m, 'droits' => droits_des_sets(sets_des_membres()[$mid] ?? [])])] . '. Son identifiant de connexion est ' . $ident . '.');
    } else {
        $c = ligne('SELECT * FROM {comptes} WHERE id = ?', [(int) champ_id('compte')]);
        if (!$c) {
            throw new ErreurMetier('Ce compte n’existe plus.');
        }
        $cid = (int) $c['id'];
        if ($action === 'reinitialiser') {
            if ($cid === $moi) {
                throw new ErreurMetier('Pour ton propre compte, utilise « Changer de mot de passe » sur ta fiche.');
            }
            $mdp = mot_de_passe_provisoire();
            modifier('comptes', $cid, ['mot_de_passe' => password_hash($mdp, PASSWORD_DEFAULT), 'doit_changer' => 1, 'jeton_session' => (int) $c['jeton_session'] + 1]);
            journal('Mot de passe réinitialisé', $c['identifiant']);
            $nouveaux[] = [$c['identifiant'], $c['identifiant'], $mdp];
        } elseif (in_array($action, ['activer', 'staff', 'supprimer'], true)) {
            if ($cid === $moi) {
                throw new ErreurMetier('Tu ne peux pas retirer tes propres accès. Demande à un autre administrateur.');
            }
            transaction(static function () use ($action, $c, $cid) {
                if ($action === 'supprimer') {
                    supprimer('comptes', $cid);
                    journal('Compte supprimé', $c['identifiant']);
                } elseif ($action === 'activer') {
                    modifier('comptes', $cid, ['actif' => $c['actif'] ? 0 : 1, 'jeton_session' => (int) $c['jeton_session'] + 1]);
                    journal($c['actif'] ? 'Compte bloqué' : 'Compte débloqué', $c['identifiant']);
                } else {
                    modifier('comptes', $cid, ['staff' => $c['staff'] ? 0 : 1]);
                    journal($c['staff'] ? 'Rôle Staff retiré' : 'Rôle Staff donné', $c['identifiant']);
                }
                garantir_admin();
            });
            message('ok', 'Le compte ' . $c['identifiant'] . ' est à jour.');
        }
    }
    if ($nouveaux) {
        $_SESSION['provisoires'] = $nouveaux;
    }
    rediriger(url('comptes'));
}
$provisoires = $_SESSION['provisoires'] ?? [];
unset($_SESSION['provisoires']);
$comptes = [];
$libres = $attente = [];
foreach (lignes('SELECT * FROM {comptes} ORDER BY identifiant') as $c) {
    if ($c['membre_id']) {
        $comptes[(int) $c['membre_id']] = $c;
    } elseif (!$c['staff']) {
        $attente[] = $c;
    } else {
        $libres[] = $c;
    }
}
$membres = membres_actuels();
$sans = array_filter($membres, static fn($m) => !isset($comptes[(int) $m['id']]));
debut('Comptes', 'Administration', 'Les droits de base suivent le grade et le poste. Pour en ajouter à un membre, passe par Permissions.', bouton(url('permissions'), 'Permissions', 'primary') . bouton(url('admin'), 'Retour'));
if ($provisoires) {
    $t = implode("\n", array_map(static fn($p) => $p[0] . ' : identifiant ' . $p[1] . ', mot de passe provisoire ' . $p[2], $provisoires));
    echo '<section class="provisoires"><h2>Mots de passe provisoires</h2><p>Affichés une seule fois. Transmets chacun en privé : il sera changé à la première connexion.</p><textarea id="prov" readonly rows="', min(16, count($provisoires) + 1), '" aria-label="Mots de passe provisoires">', "\n", h($t), '</textarea><button type="button" class="btn primary" data-copier="prov" hidden>Tout copier</button></section>';
}
if ($attente) {
    $choix_membres = options_membres($sans);
    echo '<section class="provisoires"><h2>Inscriptions à traiter (', count($attente), ')</h2><p>N’importe qui peut saisir le matricule d’un autre : vérifie en jeu ou sur Discord que c’est bien la bonne personne. Relier le compte à une fiche lui donne aussitôt les droits de son grade et de son poste.</p>';
    foreach ($attente as $c) {
        $propose = '';
        foreach ($sans as $m) {
            if (identifiant_membre($m) === $c['identifiant']) {
                $propose = $m['id'];
            }
        }
        echo '<article class="inscription"><div><h3>', h($c['nom'] ?: $c['identifiant']), '</h3><p class="muted">Identifiant <span class="code">', h($c['identifiant']), '</span>, inscrit le ', h(date_heure_fr($c['cree_le'])), '. ',
            $propose !== '' ? 'Une fiche du registre porte cet identifiant.' : 'Aucune fiche libre ne porte cet identifiant.', !$c['actif'] ? ' ' . pastille('Bloqué', 'alerte') : '', '</p></div>';
        if ($choix_membres) {
            echo '<form method="post" class="relier">', champ_jeton(), '<input type="hidden" name="action" value="relier"><input type="hidden" name="compte" value="', (int) $c['id'], '">',
                choix('membre', 'Fiche du registre', $choix_membres, $propose, true, 'Choisir'), '<button class="btn primary">Donner les droits</button></form>';
        }
        echo '<div class="boutons">', $propose === '' ? bouton(url('membre-edition', ['compte' => $c['id']]), 'Nouvelle recrue : créer sa fiche') : '',
            confirmer('Donner le rôle Staff', 'Cette personne deviendra administrateur du site, sans être au registre.', ['action' => 'staff', 'compte' => $c['id']], 'Donner le rôle Staff'),
            confirmer('Refuser', 'Le compte est supprimé. La personne pourra se réinscrire.', ['action' => 'supprimer', 'compte' => $c['id']], 'Refuser l’inscription'), '</div></article>';
    }
    echo '</section>';
}
if ($sans) {
    echo '<form method="post" class="bandeau">', champ_jeton(), '<input type="hidden" name="action" value="creer_tous"><p>', pluriel(count($sans), 'membre n’a pas de compte', 'membres n’ont pas de compte'), '.</p><button class="btn primary">Créer les comptes manquants</button></form>';
}
$bouton = static fn(string $action, array $c, string $texte) => '<form method="post">' . champ_jeton() . '<input type="hidden" name="action" value="' . $action . '"><input type="hidden" name="compte" value="' . (int) $c['id'] . '"><button class="btn">' . h($texte) . '</button></form>';
$gestion = static function (array $c) use ($moi, $bouton): string {
    if ((int) $c['id'] === $moi) {
        return '<span class="muted">Ton compte</span>';
    }
    return '<details class="menu"><summary class="btn">Gérer</summary><div>' . $bouton('reinitialiser', $c, 'Nouveau mot de passe') . $bouton('staff', $c, $c['staff'] ? 'Retirer le rôle Staff' : 'Donner le rôle Staff') . $bouton('activer', $c, $c['actif'] ? 'Bloquer l’accès' : 'Débloquer l’accès') . $bouton('supprimer', $c, 'Supprimer le compte') . '</div></details>';
};
$etat = static fn(array $c) => (!$c['actif'] ? pastille('Bloqué', 'alerte') : ($c['doit_changer'] ? pastille('Provisoire', 'attention') : pastille('Actif', 'ok'))) . ($c['staff'] ? ' ' . pastille('Staff', 'neutre') : '');
echo '<div class="scroll"><table class="cartes"><thead><tr><th>Membre</th><th>Identifiant</th><th>Niveau d’accès</th><th>Compte</th><th>Dernière connexion</th><th></th></tr></thead><tbody>';
foreach ($membres as $m) {
    $c = $comptes[(int) $m['id']] ?? null;
    $sets = sets_des_membres()[(int) $m['id']] ?? [];
    $role = role_de(['compte' => $c ?? ['staff' => 0], 'membre' => $m, 'droits' => droits_des_sets($sets)]);
    echo '<tr><td>', lien_membre($m, true), '</td><td class="code">', h($c['identifiant'] ?? identifiant_membre($m)), '</td><td>', h(ROLES[$role]), $sets ? '<small>+ ' . h(implode(', ', array_column($sets, 'nom'))) . '</small>' : '', '</td><td>', $c ? $etat($c) : pastille('Aucun', 'neutre'), '</td><td class="nb">', $c && $c['dernier_acces'] ? h(date_fr($c['dernier_acces'])) : '', '</td><td>',
        $c ? $gestion($c) : '<form method="post">' . champ_jeton() . '<input type="hidden" name="action" value="creer"><input type="hidden" name="membre" value="' . (int) $m['id'] . '"><button class="btn">Créer</button></form>', '</td></tr>';
}
echo '</tbody></table></div><section class="espace"><h2>Comptes Staff hors registre</h2>';
if ($libres) {
    echo '<div class="scroll"><table class="cartes"><thead><tr><th>Nom</th><th>Identifiant</th><th>Compte</th><th>Dernière connexion</th><th></th></tr></thead><tbody>';
    foreach ($libres as $c) {
        echo '<tr><td>', h($c['nom'] ?: $c['identifiant']), '</td><td class="code">', h($c['identifiant']), '</td><td>', $etat($c), '</td><td class="nb">', $c['dernier_acces'] ? h(date_fr($c['dernier_acces'])) : '', '</td><td>', $gestion($c), '</td></tr>';
    }
    echo '</tbody></table></div>';
}
echo '<form method="post" class="formulaire etroit">', champ_jeton(), '<input type="hidden" name="action" value="creer_staff">', saisie('nom', 'Nom du membre du staff', '', ['required' => 1, 'maxlength' => 60, 'aide' => 'Pour quelqu’un qui n’est pas au registre de la légion. Accès administrateur complet.']), '<div class="large"><button class="btn">Créer un compte Staff</button></div></form></section>';
fin();
