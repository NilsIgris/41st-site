<?php
// Point d'entrée unique du site.
define('SITE41', true);
require __DIR__ . '/app/bootstrap.php';

if (!installe()) {
    header('Location: install.php');
    exit;
}

const PAGES = ['connexion', 'inscription', 'attente', 'deconnexion', 'mot-de-passe', 'accueil', 'organisation', 'poste', 'personnage', 'postes', 'medailles', 'effectif', 'membre',
    'membre-edition', 'documents', 'document', 'document-edition', 'corbeille', 'promotions', 'propositions', 'promouvoir', 'decerner', 'annonce',
    'radio', 'blacklist', 'import', 'tableau', 'admin', 'comptes', 'permissions', 'permission-set', 'referentiel', 'journal'];

ob_start();
try {
    entetes_securite();
    mettre_a_jour_base();
    demarrer_session();

    $page_courante = param('p') ?: 'accueil';
    $u = utilisateur();

    if (est_post()) {
        if (!$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            message('erreur', 'Envoi trop lourd pour le serveur : ' . taille_lisible(taille_max_fichier()) . ' au plus par fichier. Rien n’a été enregistré.');
            rediriger($u ? url('documents') : url('connexion'));
        }
        if (!verifier_jeton()) {
            message('erreur', 'La page avait expiré. Rien n’a été enregistré, recommence.');
            rediriger($u ? url('accueil') : url('connexion'));
        }
    }

    if (!in_array($page_courante, PAGES, true)) {
        throw new Introuvable('Cette page n’existe pas.');
    }
    if (!$u && !in_array($page_courante, ['connexion', 'inscription'], true)) {
        rediriger(url('connexion'));
    }
    if ($u && $u['compte']['doit_changer'] && !in_array($page_courante, ['mot-de-passe', 'deconnexion'], true)) {
        rediriger(url('mot-de-passe'));
    }

    if ($u && sans_droits() && !in_array($page_courante, ['attente', 'mot-de-passe', 'deconnexion'], true)) {
        rediriger(url('attente'));
    }

    require __DIR__ . '/app/pages/' . $page_courante . '.php';
} catch (AccesRefuse $e) {
    ob_clean();
    page_erreur(403, 'Accès refusé', $e->getMessage());
} catch (Introuvable $e) {
    ob_clean();
    page_erreur(404, 'Introuvable', $e->getMessage());
} catch (ErreurMetier $e) {
    // Les formulaires gèrent leurs propres erreurs ; ici, retour à la même page avec le message.
    ob_clean();
    message('erreur', $e->getMessage());
    rediriger('index.php?' . http_build_query(array_filter($_GET, 'is_string')));
} catch (Throwable $e) {
    ob_clean();
    error_log('[41st] ' . $e);
    http_response_code(500);
    echo '<!doctype html><html lang="fr"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Erreur</title>',
        '<link rel="stylesheet" href="assets/css/app.css"><body><main class="wrap view"><h1>Le site a rencontré un problème</h1>',
        '<p class="lede">Rien n’a été enregistré. Réessaie dans un instant. Si le problème continue, préviens un administrateur : le détail est dans le journal d’erreurs PHP du serveur.</p></main></body></html>';
}
ob_end_flush();
