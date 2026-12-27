<?php
// Pièces jointes des documents. Elles sont rangées hors d'atteinte directe et servies par fichier.php.
if (!defined('SITE41')) { http_response_code(404); exit; }

const TYPES_FICHIERS = ['application/pdf' => 'pdf', 'image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp', 'image/gif' => 'gif'];
const TAILLE_MAX = 15728640; // 15 Mo

function octets_reglage(string $v): int
{
    $n = (int) $v;
    $u = strtolower(substr(trim($v), -1));
    return $u === 'g' ? $n * 1073741824 : ($u === 'm' ? $n * 1048576 : ($u === 'k' ? $n * 1024 : $n));
}

/** Limite réelle : la plus basse entre celle du site et celles de l'hébergeur. */
function taille_max_fichier(): int
{
    $l = [TAILLE_MAX];
    foreach (['upload_max_filesize', 'post_max_size'] as $r) {
        $n = octets_reglage((string) ini_get($r));
        if ($n > 0) {
            $l[] = $n;
        }
    }
    return min($l);
}

function taille_lisible(int $o): string
{
    return $o >= 1048576 ? str_replace('.', ',', (string) round($o / 1048576, 1)) . ' Mo' : max(1, (int) round($o / 1024)) . ' Ko';
}

/** Contrôle les fichiers envoyés et rend la liste de ceux à enregistrer. */
function fichiers_recus(string $champ): array
{
    $f = $_FILES[$champ] ?? null;
    if (!$f || !is_array($f['name'])) {
        return [];
    }
    $r = [];
    foreach ($f['name'] as $i => $nom) {
        $e = $f['error'][$i];
        if ($e === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $nom = trim(preg_replace('/[\x00-\x1F\x7F\/\\\\\[\]|]/u', '', (string) $nom)) ?: 'fichier';
        $nom = mb_strlen($nom) > 120 ? mb_substr($nom, 0, 100) . '….' . pathinfo($nom, PATHINFO_EXTENSION) : $nom;
        if ($e === UPLOAD_ERR_INI_SIZE || $e === UPLOAD_ERR_FORM_SIZE || $f['size'][$i] > TAILLE_MAX) {
            throw new ErreurMetier('« ' . $nom . ' » est trop lourd : ' . taille_lisible(taille_max_fichier()) . ' au plus.');
        }
        if ($e !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'][$i])) {
            throw new ErreurMetier('« ' . $nom . ' » n’a pas pu être envoyé. Réessaie.');
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name'][$i]);
        if (!isset(TYPES_FICHIERS[$mime])) {
            throw new ErreurMetier('« ' . $nom . ' » : seuls les PDF et les images PNG, JPG, WebP et GIF sont acceptés.');
        }
        $r[] = ['nom' => $nom, 'mime' => $mime, 'taille' => (int) $f['size'][$i], 'tmp' => $f['tmp_name'][$i]];
    }
    return $r;
}

function enregistrer_fichiers(int $document, array $recus): int
{
    foreach ($recus as $f) {
        $stockage = bin2hex(random_bytes(20)) . '.' . TYPES_FICHIERS[$f['mime']];
        if (!move_uploaded_file($f['tmp'], dossier_stockage() . '/' . $stockage)) {
            throw new ErreurMetier('Le dossier « stockage » n’est pas accessible en écriture sur le serveur.');
        }
        inserer('fichiers', ['document_id' => $document, 'nom' => $f['nom'], 'stockage' => $stockage, 'mime' => $f['mime'], 'taille' => $f['taille'], 'ajoute_le' => maintenant()]);
    }
    return count($recus);
}

function fichiers_de(int $document): array
{
    return lignes('SELECT * FROM {fichiers} WHERE document_id = ? ORDER BY id', [$document]);
}

function effacer_du_disque(array $fichiers): void
{
    foreach ($fichiers as $f) {
        $c = dossier_stockage() . '/' . basename($f['stockage']);
        if (is_file($c)) {
            unlink($c);
        }
    }
}
