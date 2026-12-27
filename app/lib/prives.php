<?php
/* Données privées (Steam ID, blâmes, marqueurs, notes, motifs de réserve, blacklist).
   Elles arrivent par un fichier JSON envoyé à la main, jamais par le dépôt Git. */
if (!defined('SITE41')) { http_response_code(404); exit; }

/** Lit le fichier envoyé. Null si aucun fichier n'a été choisi. */
function lire_donnees_privees(string $champ): ?array
{
    $f = $_FILES[$champ] ?? null;
    if (!$f || is_array($f['error']) || $f['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 2097152 || !is_uploaded_file($f['tmp_name'])) {
        throw new ErreurMetier('Le fichier de données privées n’a pas pu être lu.');
    }
    $d = json_decode((string) file_get_contents($f['tmp_name']), true);
    if (!is_array($d) || !is_array($d['membres'] ?? null) || !is_array($d['blacklist'] ?? null)) {
        throw new ErreurMetier('Ce fichier n’est pas le fichier « donnees-privees.json » du site.');
    }
    return $d;
}

/** Remplit seulement ce qui est vide : une valeur déjà saisie sur le site n'est jamais écrasée. */
function appliquer_donnees_privees(array $d): array
{
    $txt = static fn(array $x, string $k, int $max) => is_scalar($x[$k] ?? null) ? mb_substr(trim((string) $x[$k]), 0, $max) : '';
    $marqueurs = array_column(lignes('SELECT id, nom FROM {marqueurs}'), 'id', 'nom');
    $par_cle = [];
    foreach (lignes('SELECT * FROM {membres} WHERE ancien = 0') as $m) {
        $par_cle[$m['matricule'] ?? $m['nom']] = $m;
    }
    $n = 0;
    foreach ($d['membres'] as $x) {
        $m = is_array($x) ? ($par_cle[$txt($x, 'membre', 60)] ?? null) : null;
        if (!$m) {
            continue;
        }
        $maj = [];
        if ($m['steam_id'] === '' && $txt($x, 'steam_id', 120) !== '') {
            $maj['steam_id'] = $txt($x, 'steam_id', 120);
        }
        if (!$m['blames'] && (int) $txt($x, 'blames', 3) > 0) {
            $maj['blames'] = min(99, (int) $txt($x, 'blames', 3));
        }
        if (trim((string) $m['notes']) === '' && $txt($x, 'notes', 5000) !== '') {
            $maj['notes'] = $txt($x, 'notes', 5000);
        }
        if (!$m['marqueur_id'] && isset($marqueurs[$txt($x, 'marqueur', 60)])) {
            $maj['marqueur_id'] = $marqueurs[$txt($x, 'marqueur', 60)];
        }
        if ($maj) {
            modifier('membres', (int) $m['id'], $maj + ['maj_le' => maintenant()]);
            $n++;
        }
        if ($txt($x, 'motif_reserve', 255) !== '') {
            q("UPDATE {reserves} SET motif = ? WHERE membre_id = ? AND en_cours = 1 AND motif = ''", [$txt($x, 'motif_reserve', 255), $m['id']]);
        }
    }
    $b = 0;
    foreach ($d['blacklist'] as $x) {
        if (is_array($x) && $txt($x, 'nom', 100) !== '' && !valeur('SELECT id FROM {blacklist} WHERE nom = ?', [$txt($x, 'nom', 100)])) {
            inserer('blacklist', ['nom' => $txt($x, 'nom', 100), 'steam64' => $txt($x, 'steam64', 60), 'steam0' => $txt($x, 'steam0', 60), 'motif' => $txt($x, 'motif', 255)]);
            $b++;
        }
    }
    return [$n, $b];
}
