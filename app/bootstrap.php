<?php
// Démarrage commun à toutes les pages.
if (!defined('SITE41')) { http_response_code(404); exit; }

const VERSION = '1.4.0';
define('RACINE', dirname(__DIR__));

/* Les réglages et les fichiers déposés vivent de préférence à côté du site, hors du dépôt Git
   et hors d'atteinte du web : une mise à jour ou un nouveau clonage ne les efface pas. */
define('DONNEES_EXTERNES', dirname(RACINE) . '/41st-donnees');
define('EXTERNE', @is_file(DONNEES_EXTERNES . '/config.php'));

function chemin_config(): string
{
    return EXTERNE ? DONNEES_EXTERNES . '/config.php' : __DIR__ . '/config.php';
}

/** Dossier des fichiers déposés. L'installateur peut l'indiquer avant que le site soit configuré. */
function dossier_stockage(?string $nouveau = null): string
{
    static $d = null;
    if ($nouveau !== null) {
        $d = $nouveau;
    }
    return $d ?? ($d = EXTERNE ? DONNEES_EXTERNES . '/stockage' : RACINE . '/stockage');
}

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
mb_internal_encoding('UTF-8');
date_default_timezone_set('Europe/Paris');

set_error_handler(static function (int $niveau, string $texte, string $fichier, int $ligne) {
    if (!(error_reporting() & $niveau)) {
        return false;
    }
    if ($niveau === E_DEPRECATED || $niveau === E_USER_DEPRECATED) {
        return false;
    }
    throw new ErrorException($texte, 0, $niveau, $fichier, $ligne);
});

/** Réglages de connexion. L'installateur peut fournir les siens avant d'écrire le fichier. */
function config(?array $nouvelle = null): array
{
    static $c = null;
    if ($nouvelle !== null) {
        $c = $nouvelle;
    }
    if ($c === null) {
        $c = require chemin_config();
    }
    return $c;
}

function installe(): bool
{
    return is_file(chemin_config());
}

foreach (['outils', 'db', 'auth', 'donnees', 'droits', 'fichiers', 'prives', 'icones', 'migrations', 'vue'] as $lib) {
    require __DIR__ . '/lib/' . $lib . '.php';
}

function entetes_securite(): void
{
    header('Content-Type: text/html; charset=utf-8');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    header('Cache-Control: private, no-store');
}
