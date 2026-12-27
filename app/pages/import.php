<?php
if (!defined('SITE41')) { http_response_code(404); exit; }

exiger(est_admin());
$erreur = '';
if (est_post()) {
    try {
        $d = lire_donnees_privees('prive');
        if (!$d) {
            throw new ErreurMetier('Choisis le fichier « donnees-privees.json ».');
        }
        [$n, $b] = transaction(static function () use ($d) {
            $r = appliquer_donnees_privees($d);
            journal('Import des données privées', '', pluriel($r[0], 'fiche complétée', 'fiches complétées') . ', ' . pluriel($r[1], 'entrée de blacklist', 'entrées de blacklist'));
            return $r;
        });
        message('ok', pluriel($n, 'fiche complétée', 'fiches complétées') . ' et ' . pluriel($b, 'entrée ajoutée', 'entrées ajoutées') . ' à la blacklist.');
        rediriger(url('admin'));
    } catch (ErreurMetier $e) {
        $erreur = $e->getMessage();
    }
}
debut('Données privées', 'Administration', 'Steam ID, blâmes, marqueurs, motifs de réserve et blacklist. L’import remplit seulement les champs vides.', bouton(url('admin'), 'Retour'));
if ($erreur !== '') {
    echo '<p class="message erreur" role="alert">', h($erreur), '</p>';
}
echo '<form method="post" enctype="multipart/form-data" class="formulaire etroit">', champ_jeton(), '<label class="champ"><span>Fichier donnees-privees.json</span><input type="file" name="prive" accept=".json" required></label><div class="large"><button class="btn primary">Importer</button></div></form>';
fin();
