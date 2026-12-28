<?php
// Sert une pièce jointe après vérification des droits.
define('SITE41', true);
require __DIR__ . '/app/bootstrap.php';

if (!installe()) {
    http_response_code(404);
    exit;
}
try {
    mettre_a_jour_base();
    demarrer_session();
    $u = utilisateur();
    $f = $u && !$u['compte']['doit_changer'] && !sans_droits()
        ? ligne('SELECT f.*, d.reserve_officiers, d.supprime_le FROM {fichiers} f JOIN {documents} d ON d.id = f.document_id WHERE f.id = ?', [param_id()])
        : null;
    $chemin = $f ? dossier_stockage() . '/' . basename($f['stockage']) : '';
    if (!$f || !peut_voir_document($f) || !is_file($chemin)) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Fichier introuvable.';
        exit;
    }
    session_write_close();
    header('Content-Type: ' . $f['mime']);
    header('Content-Length: ' . filesize($chemin));
    header('X-Content-Type-Options: nosniff');
    header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; frame-ancestors 'self'");
    header('Cache-Control: private, max-age=3600');
    header("Content-Disposition: inline; filename*=UTF-8''" . rawurlencode($f['nom']));
    readfile($chemin);
} catch (Throwable $e) {
    error_log('[41st] ' . $e);
    http_response_code(500);
}
