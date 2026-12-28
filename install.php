<?php
// Installation en une page. Se verrouille dès que app/config.php existe.
define('SITE41', true);
if (PHP_VERSION_ID < 80000) {
    header('Content-Type: text/html; charset=utf-8');
    exit('<meta charset="utf-8">Ce site demande PHP 8.0 ou plus récent. Version actuelle : ' . PHP_VERSION . '. Change la version de PHP dans le panneau de ton hébergeur.');
}
require __DIR__ . '/app/bootstrap.php';
entetes_securite();

if (installe()) {
    http_response_code(403);
    echo '<!doctype html><html lang="fr"><meta charset="utf-8"><title>Déjà installé</title><link rel="stylesheet" href="assets/css/app.css"><body><main class="wrap view narrow"><h1>Site déjà installé</h1><p class="lede">Cette page est verrouillée.</p><p><a class="btn primary" href="index.php">Ouvrir le site</a></p></main></body></html>';
    exit;
}

$problemes = [];
foreach (['pdo_mysql', 'mbstring', 'fileinfo', 'session'] as $ext) {
    if (!extension_loaded($ext)) {
        $problemes[] = "L’extension PHP « $ext » manque. Active-la dans le panneau de ton hébergeur.";
    }
}

/** Le dossier parent convient s'il est accessible en écriture et invisible depuis le web. */
$parent = dirname(RACINE);
$web = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? '')) ?: '';
$dehors = $web !== '' && $web !== '/' && strpos(rtrim((string) @realpath($parent), '/') . '/', rtrim($web, '/') . '/') !== 0 && @is_writable($parent);
foreach ($dehors ? [] : ['app' => __DIR__ . '/app', 'stockage' => RACINE . '/stockage'] as $nom => $chemin) {
    if (!is_writable($chemin)) {
        $problemes[] = "Le dossier « $nom » n’est pas accessible en écriture. Passe-le en 755 ou 775 depuis ton client FTP.";
    }
}

/** Crée les tables puis reprend les données. */
function installer(array $config, string $admin, string $mdp, bool $dehors, ?array $prive): void
{
    config($config);
    try {
        db($config);
    } catch (PDOException $e) {
        throw new ErreurMetier('Connexion à la base impossible. Vérifie l’hôte, le nom de la base, l’utilisateur et le mot de passe. Réponse du serveur : ' . $e->getMessage());
    }
    $schema = require __DIR__ . '/app/schema.php';
    foreach (array_keys($schema) as $t) {
        if (valeur('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?', [$config['db_prefixe'] . $t])) {
            throw new ErreurMetier("La base contient déjà une table « {$config['db_prefixe']}$t ». Choisis un autre préfixe, ou supprime les tables de l’ancienne installation.");
        }
    }
    $base = $dehors ? DONNEES_EXTERNES : __DIR__ . '/app';
    if ($dehors) {
        foreach ([$base, $base . '/stockage'] as $d) {
            if (!is_dir($d) && !mkdir($d, 0750)) {
                throw new ErreurMetier('Création du dossier « 41st-donnees » impossible à côté du site.');
            }
            // Protection de secours, au cas où ce dossier deviendrait visible depuis le web.
            copy(__DIR__ . '/app/.htaccess', $d . '/.htaccess');
        }
        dossier_stockage($base . '/stockage');
    }
    $faites = [];
    try {
        foreach ($schema as $t => $def) {
            db()->exec(sql('CREATE TABLE {' . $t . '} (' . $def . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'));
            $faites[] = $t;
        }
        transaction(static function () use ($admin, $mdp, $prive) {
            reprendre_donnees(require __DIR__ . '/app/seed.php', $admin, $mdp);
            if ($prive) {
                appliquer_donnees_privees($prive);
            }
        });
        $code = "<?php\n// Écrit par l’installateur. Ne partage jamais ce fichier.\nif (!defined('SITE41')) { http_response_code(404); exit; }\n\nreturn " . var_export($config, true) . ";\n";
        if (file_put_contents($base . '/config.php', $code, LOCK_EX) === false) {
            throw new ErreurMetier('Écriture du fichier config.php impossible. Vérifie les droits des dossiers du site.');
        }
        @chmod($base . '/config.php', 0640);
    } catch (Throwable $e) {
        foreach (array_reverse($faites) as $t) {
            db()->exec(sql('DROP TABLE IF EXISTS {' . $t . '}'));
        }
        throw $e;
    }
}

function reprendre_donnees(array $s, string $admin, string $mdp): void
{
    $maintenant = maintenant();
    $g = $sp = $mk = $un = $mb = $md = [];
    foreach ($s['grades'] as [$code, $nom, $cat, $ordre, $section]) {
        $g[$code] = inserer('grades', ['code' => $code, 'nom' => $nom, 'categorie' => $cat, 'ordre' => $ordre * 10, 'promo_section' => $section]);
    }
    foreach ($s['specialites'] as $i => [$nom]) {
        $sp[$nom] = inserer('specialites', ['nom' => $nom, 'documents' => in_array($nom, ['Réserve', 'Officier'], true) ? 0 : 1, 'reserve' => $nom === 'Réserve' ? 1 : 0, 'ordre' => ($i + 1) * 10]);
    }
    foreach ($s['marqueurs'] as $i => $nom) {
        $mk[$nom] = inserer('marqueurs', ['nom' => $nom, 'absence' => $nom === 'En absence' ? 1 : 0, 'bloque_promo' => $nom === 'Promotion interdite' ? 1 : 0, 'ordre' => ($i + 1) * 10]);
    }
    foreach ($s['unites'] as $i => [$cle, $nom, $type, $parent, $spe, $sous]) {
        $un[$cle] = inserer('unites', ['nom' => $nom, 'type' => $type, 'parent_id' => $parent ? $un[$parent] : null, 'specialite_id' => $spe ? $sp[$spe] : null, 'sous_titre' => $sous, 'ordre' => ($i + 1) * 10]);
    }
    foreach ($s['membres'] as $m) {
        $cle = $m['matricule'] ?? $m['nom'];
        $d = $m;
        $d['grade_id'] = isset($m['grade']) ? $g[$m['grade']] : null;
        $d['specialite_id'] = isset($m['specialite']) ? $sp[$m['specialite']] : null;
        $d['marqueur_id'] = isset($m['marqueur']) ? $mk[$m['marqueur']] : null;
        unset($d['grade'], $d['specialite'], $d['marqueur']);
        $mb[$cle] = inserer('membres', $d + ['maj_le' => $maintenant]);
        if (!empty($m['date_promo'])) {
            inserer('promotions', ['membre_id' => $mb[$cle], 'nouveau_grade' => $m['grade'], 'le' => $m['date_promo'], 'type' => 'reprise', 'motif' => '']);
        }
    }
    $rang = [];
    foreach ($s['postes'] as [$unite, $grade, $fonction, $titre, $membre, $tempo]) {
        $rang[$unite] = ($rang[$unite] ?? 0) + 10;
        inserer('postes', ['unite_id' => $un[$unite], 'grade_id' => $g[$grade], 'fonction' => $fonction, 'titre' => $titre, 'membre_id' => $membre !== null ? $mb[$membre] : null, 'tempo' => $tempo, 'ordre' => $rang[$unite]]);
    }
    foreach ($s['medailles'] as $i => [$nom, $classe]) {
        $md[$nom] = inserer('medailles', ['nom' => $nom, 'classe' => $classe, 'ordre' => ($i + 1) * 10, 'description' => '']);
    }
    foreach ($s['decorations'] as [$membre, $medaille, $niveau]) {
        inserer('decorations', ['membre_id' => $mb[$membre], 'medaille_id' => $md[$medaille], 'niveau' => $niveau]);
    }
    foreach ($s['reserves'] as [$membre]) {
        inserer('reserves', ['membre_id' => $mb[$membre]]);
    }
    foreach ($s['codes_radio'] as $i => [$rub, $code, $sens]) {
        inserer('codes_radio', ['rubrique' => $rub, 'code' => $code, 'signification' => $sens, 'ordre' => ($i + 1) * 10]);
    }
    foreach ($s['fiches_poste'] as $i => [$rub, $etiq, $titre, $intro, $points]) {
        inserer('fiches_poste', ['rubrique' => $rub, 'etiquette' => $etiq, 'titre' => $titre, 'intro' => $intro, 'points' => $points, 'ordre' => ($i + 1) * 10]);
    }
    foreach ($s['blocs'] as [$cle, $titre, $contenu]) {
        inserer('blocs', ['cle' => $cle, 'titre' => $titre, 'contenu' => $contenu]);
    }
    foreach ($s['documents'] as $doc) {
        $id = inserer('documents', ['titre' => $doc['titre'], 'corps' => $doc['corps'], 'specialite_id' => $doc['specialite'] ? $sp[$doc['specialite']] : null,
            'auteur_nom' => 'Reprise des documents', 'cree_le' => $maintenant, 'maj_nom' => 'Reprise des documents', 'maj_le' => $maintenant]);
        $ids = [];
        foreach ($doc['fichiers'] as [$nom, $mime]) {
            $source = __DIR__ . '/app/seed_files/' . $nom;
            $stockage = bin2hex(random_bytes(20)) . '.' . TYPES_FICHIERS[$mime];
            if (!is_file($source) || !copy($source, dossier_stockage() . '/' . $stockage)) {
                throw new ErreurMetier("Le fichier app/seed_files/$nom manque ou n’a pas pu être copié. Vérifie que le dépôt a été importé en entier.");
            }
            $ids[] = inserer('fichiers', ['document_id' => $id, 'nom' => $nom, 'stockage' => $stockage, 'mime' => $mime, 'taille' => filesize($source), 'ajoute_le' => $maintenant]);
        }
        modifier('documents', $id, ['corps' => preg_replace_callback('/\[image:(\d+)\|/', static fn($m) => '[image:' . $ids[(int) $m[1]] . '|', $doc['corps'])]);
    }
    donnees_v2();
    donnees_v3();
    inserer('reglages', ['cle' => 'version_base', 'valeur' => (string) VERSION_BASE]);
    $identifiant = normaliser_identifiant($admin);
    $lie = $mb[$identifiant] ?? null;
    $m = $lie ? membre((int) $lie) : null;
    $lie = $m ? $lie : null;
    inserer('comptes', ['identifiant' => $identifiant, 'nom' => $m ? '' : mb_substr(trim($admin), 0, 60), 'mot_de_passe' => password_hash($mdp, PASSWORD_DEFAULT),
        'membre_id' => $m && !$m['ancien'] ? $lie : null, 'staff' => $m && $m['categorie'] === 'sup' ? 0 : 1, 'doit_changer' => 0, 'cree_le' => $maintenant]);
    inserer('journal', ['le' => $maintenant, 'nom' => 'Système', 'action' => 'Installation', 'objet' => 'Version ' . VERSION, 'detail' => '']);
}

$erreur = '';
$fini = false;
$v = ['hote' => 'localhost', 'port' => '3306', 'base' => '', 'utilisateur' => '', 'prefixe' => 'l41_', 'admin' => '4060'];
if (est_post() && !$problemes) {
    foreach ($v as $k => $x) {
        $v[$k] = champ($k, 100);
    }
    $brut = static fn($k) => is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
    try {
        if ($v['hote'] === '' || $v['base'] === '' || $v['utilisateur'] === '') {
            throw new ErreurMetier('Remplis l’hôte, le nom de la base et l’utilisateur.');
        }
        if (!preg_match('/^[A-Za-z0-9_.\-]+$/', $v['hote']) || !preg_match('/^[^;=]+$/', $v['base']) || !ctype_digit($v['port'])) {
            throw new ErreurMetier('L’hôte, le port ou le nom de la base contient un caractère inattendu.');
        }
        if (!preg_match('/^[a-z0-9_]{0,20}$/', $v['prefixe'])) {
            throw new ErreurMetier('Le préfixe ne peut contenir que des minuscules, des chiffres et _ (20 au plus).');
        }
        if (normaliser_identifiant($v['admin']) === '') {
            throw new ErreurMetier('Indique ton matricule.');
        }
        verifier_nouveau_mdp($brut('mdp'), $brut('mdp2'), normaliser_identifiant($v['admin']));
        installer(['db_hote' => $v['hote'], 'db_port' => (int) $v['port'], 'db_nom' => $v['base'], 'db_utilisateur' => $v['utilisateur'], 'db_mot_de_passe' => $brut('dbmdp'), 'db_prefixe' => $v['prefixe']], $v['admin'], $brut('mdp'), $dehors, lire_donnees_privees('prive'));
        $fini = true;
    } catch (ErreurMetier $e) {
        $erreur = $e->getMessage();
    } catch (Throwable $e) {
        error_log('[41st] ' . $e);
        $erreur = 'L’installation s’est arrêtée et les tables créées ont été retirées. Détail : ' . $e->getMessage();
    }
}
?>
<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>Installation · 41st Légion d’Élite</title><link rel="icon" href="assets/img/favicon.png"><link rel="stylesheet" href="assets/css/app.css"></head><body>
<main class="wrap view narrow">
<div class="kicker">Installation</div><h1>41st Légion d’Élite</h1>
<?php if ($fini): ?>
<p class="message ok">Le site est installé, avec l’effectif, l’organigramme, les médailles et les documents.</p>
<p class="lede">L’installateur est verrouillé. Connecte-toi avec ton matricule. Les autres comptes se créent dans Administration, Comptes.</p>
<p><a class="btn primary" href="index.php">Se connecter</a></p>
<?php else: ?>
<p class="lede">Crée une base MySQL dans le panneau de ton hébergeur, puis recopie ici ses informations.</p>
<?php foreach ($problemes as $p): ?><p class="message erreur"><?= h($p) ?></p><?php endforeach ?>
<?php if ($erreur !== ''): ?><p class="message erreur" role="alert"><?= h($erreur) ?></p><?php endif ?>
<form method="post" enctype="multipart/form-data" class="formulaire">
<h2 class="large">Base de données</h2>
<?= saisie('hote', 'Hôte', $v['hote'], ['required' => 1]) . saisie('port', 'Port', $v['port'], ['required' => 1]) . saisie('base', 'Nom de la base', $v['base'], ['required' => 1])
    . saisie('utilisateur', 'Utilisateur', $v['utilisateur'], ['required' => 1, 'autocomplete' => 'off']) . saisie('dbmdp', 'Mot de passe de la base', '', ['type' => 'password', 'autocomplete' => 'off'])
    . saisie('prefixe', 'Préfixe des tables', $v['prefixe'], ['aide' => 'Permet de partager la base avec un autre site.']) ?>
<h2 class="large">Premier administrateur</h2>
<?= saisie('admin', 'Ton matricule', $v['admin'], ['required' => 1, 'aide' => 'S’il est au registre, le compte est relié à ta fiche.']) . saisie('mdp', 'Mot de passe', '', ['type' => 'password', 'required' => 1, 'autocomplete' => 'new-password', 'minlength' => MDP_MIN, 'aide' => MDP_MIN . ' caractères au moins.'])
    . saisie('mdp2', 'Confirme le mot de passe', '', ['type' => 'password', 'required' => 1, 'autocomplete' => 'new-password']) ?>
<h2 class="large">Données privées</h2>
<label class="champ large"><span>Fichier donnees-privees.json (facultatif)</span><input type="file" name="prive" accept=".json"><small>Steam ID, blâmes et blacklist, qui ne sont pas dans le dépôt GitHub. Peut aussi se faire plus tard dans Administration.</small></label>
<p class="large info">Réglages et fichiers déposés seront rangés <?= $dehors ? 'dans le dossier « 41st-donnees », à côté du site : une mise à jour depuis GitHub n’y touche pas.' : 'dans le dossier du site (app/config.php et stockage) : l’hébergeur ne permet pas d’écrire à côté.' ?></p>
<div class="large"><button class="btn primary"<?= $problemes ? ' disabled' : '' ?>>Installer le site</button></div>
</form>
<?php endif ?>
</main></body></html>
