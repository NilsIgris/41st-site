<?php
// Gabarit commun et petits éléments d'affichage.
if (!defined('SITE41')) { http_response_code(404); exit; }

function navigation(): array
{
    $n = ['accueil' => 'Accueil', 'organisation' => 'Organisation', 'postes' => 'Postes', 'medailles' => 'Médailles',
        'effectif' => 'Effectif', 'documents' => 'Documents', 'promotions' => 'Promotions', 'radio' => 'Radio'];
    if (peut_voir_blacklist()) {
        $n['blacklist'] = 'Blacklist';
    }
    if (est_officier()) {
        $n['tableau'] = 'Tableau de bord';
    }
    if (est_admin()) {
        $attente = inscriptions_en_attente();
        $n['admin'] = 'Administration' . ($attente ? ' (' . $attente . ')' : '');
    }
    return $n;
}

/** Page du menu à mettre en évidence pour une page donnée. */
function rubrique_de(string $page): string
{
    $r = ['poste' => 'organisation', 'membre' => 'effectif', 'membre-edition' => 'effectif', 'promouvoir' => 'promotions', 'decerner' => 'medailles',
        'annonce' => 'promotions', 'propositions' => 'promotions', 'document' => 'documents', 'document-edition' => 'documents', 'corbeille' => 'documents',
        'comptes' => 'admin', 'referentiel' => 'admin', 'journal' => 'admin', 'import' => 'admin'];
    return $r[$page] ?? $page;
}

function debut(string $titre, string $kicker = '', string $intro = '', string $actions = '', bool $nu = false): void
{
    global $page_courante;
    $u = utilisateur();
    $complet = $u && !$u['compte']['doit_changer'];
    echo '<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">',
        '<meta name="robots" content="noindex, nofollow"><title>', h($titre), ' · 41st Légion d’Élite</title>',
        '<link rel="icon" type="image/png" href="assets/img/favicon.png"><link rel="stylesheet" href="assets/css/app.css?v=', VERSION, '">',
        '<script src="assets/js/app.js?v=', VERSION, '" defer></script></head><body>';
    echo '<a class="saut" href="#contenu">Aller au contenu</a>';
    if ($complet) {
        echo '<header class="top"><div class="wrap barre"><a class="brand" href="', url('accueil'), '"><img src="assets/img/logo-41.png" alt="" width="44" height="44"><span>41st Légion d’Élite</span></a>',
            '<div class="moi"><a href="', $u['membre'] ? url('membre', ['id' => $u['membre']['id']]) : url('mot-de-passe'), '">', h(nom_utilisateur()), '</a>',
            '<span class="role-actuel">', $u['compte']['staff'] ? 'Staff' : h(ROLES[$u['role']]), '</span>',
            '<form method="post" action="', url('deconnexion'), '">', champ_jeton(), '<button class="lien">Se déconnecter</button></form></div></div>';
        echo '<nav aria-label="Navigation principale"><div class="wrap">';
        foreach (sans_droits() ? ['attente' => 'Mon inscription'] : navigation() as $p => $nom) {
            echo '<a href="', url($p), '"', rubrique_de($page_courante ?? '') === $p ? ' aria-current="page"' : '', '>', h($nom), '</a>';
        }
        echo '</div></nav></header>';
    }
    echo '<main id="contenu"', $nu ? '' : ' class="wrap view"', '>';
    if (!$nu) {
        echo '<div class="tete"><div>', $kicker !== '' ? '<div class="kicker">' . h($kicker) . '</div>' : '', '<h1>', h($titre), '</h1>',
            $intro !== '' ? '<p class="lede">' . h($intro) . '</p>' : '', '</div>', $actions !== '' ? '<div class="actions">' . $actions . '</div>' : '', '</div>';
        afficher_messages();
    }
}

function afficher_messages(): void
{
    foreach (prendre_messages() as [$type, $texte]) {
        echo '<p class="message ', h($type), '" role="', $type === 'erreur' ? 'alert' : 'status', '">', h($texte), '</p>';
    }
}

function fin(): void
{
    echo '</main>';
    if (utilisateur()) {
        echo '<footer><div class="wrap"><img src="assets/img/logo-nexus.png" alt="Nexus Community" width="56" height="56"><div>',
            '<p>41st Légion d’Élite · Nexus Community. Voir et savoir pour la gloire.</p>',
            '<p>Le règlement intérieur de la flotte prévaut sur les dispositions de la légion.</p></div></div></footer>';
    }
    echo '</body></html>';
}

function bouton(string $url, string $texte, string $classe = ''): string
{
    return '<a class="btn ' . $classe . '" href="' . h($url) . '">' . h($texte) . '</a>';
}

/** Bouton d'action en deux temps : on ouvre, puis on confirme. Fonctionne sans JavaScript. */
function confirmer(string $texte, string $question, array $caches, string $bouton = 'Confirmer', string $action = ''): string
{
    $h = '<details class="confirmer"><summary class="btn danger">' . h($texte) . '</summary><form method="post"' . ($action !== '' ? ' action="' . h($action) . '"' : '') . '>' . champ_jeton() . '<p>' . h($question) . '</p>';
    foreach ($caches as $k => $v) {
        $h .= '<input type="hidden" name="' . h($k) . '" value="' . h($v) . '">';
    }
    return $h . '<button class="btn danger plein">' . h($bouton) . '</button></form></details>';
}

function saisie(string $nom, string $libelle, $valeur = '', array $o = []): string
{
    $type = $o['type'] ?? 'text';
    $attr = '';
    foreach (['maxlength', 'min', 'max', 'autocomplete', 'placeholder', 'minlength', 'list'] as $a) {
        if (isset($o[$a])) {
            $attr .= ' ' . $a . '="' . h($o[$a]) . '"';
        }
    }
    foreach (['required', 'autofocus'] as $a) {
        $attr .= empty($o[$a]) ? '' : ' ' . $a;
    }
    return '<label class="champ"><span>' . h($libelle) . '</span><input type="' . $type . '" name="' . h($nom) . '" value="' . h($valeur) . '"' . $attr . '>'
        . (isset($o['aide']) ? '<small>' . h($o['aide']) . '</small>' : '') . '</label>';
}

function zone(string $nom, string $libelle, $valeur = '', int $rangs = 4, int $max = 2000, bool $requis = false, string $aide = ''): string
{
    return '<label class="champ large"><span>' . h($libelle) . '</span><textarea name="' . h($nom) . '" rows="' . $rangs . '" maxlength="' . $max . '"' . ($requis ? ' required' : '') . '>'
        . "\n" . h($valeur) . '</textarea>' . ($aide !== '' ? '<small>' . h($aide) . '</small>' : '') . '</label>';
}

/** @param array $options valeur => texte, ou texte de groupe => tableau d'options */
function choix(string $nom, string $libelle, array $options, $valeur = '', bool $requis = false, ?string $vide = null): string
{
    $o = $vide !== null ? '<option value="">' . h($vide) . '</option>' : '';
    $une = static fn($v, $t) => '<option value="' . h($v) . '"' . ((string) $v === (string) $valeur ? ' selected' : '') . '>' . h($t) . '</option>';
    foreach ($options as $v => $t) {
        if (is_array($t)) {
            $o .= $t ? '<optgroup label="' . h($v) . '">' . implode('', array_map($une, array_keys($t), $t)) . '</optgroup>' : '';
        } else {
            $o .= $une($v, $t);
        }
    }
    return '<label class="champ"><span>' . h($libelle) . '</span><select name="' . h($nom) . '"' . ($requis ? ' required' : '') . '>' . $o . '</select></label>';
}

function case_a_cocher(string $nom, string $libelle, $coche = false, bool $requis = false): string
{
    return '<label class="case"><input type="checkbox" name="' . h($nom) . '" value="1"' . ($coche ? ' checked' : '') . ($requis ? ' required' : '') . '> <span>' . h($libelle) . '</span></label>';
}

function lien_membre(array $m, bool $grade = false): string
{
    $id = $m['membre_id'] ?? $m['id'];
    return '<a class="membre" href="' . url('membre', ['id' => $id]) . '">' . ($grade && !empty($m['grade']) ? '<span class="grade">' . h($m['grade']) . '</span> ' : '')
        . (($m['matricule'] ?? '') !== '' && $m['matricule'] !== null ? '<span class="mat">' . h(matricule($m['matricule'])) . '</span> ' : '') . h($m['nom']) . '</a>';
}

function pastille(string $texte, string $classe = ''): string
{
    return '<span class="pill ' . $classe . '">' . h($texte) . '</span>';
}

function pastille_statut(string $s): string
{
    return pastille($s, ['Actif' => 'ok', 'En absence' => 'attention', 'Réserve' => 'neutre', 'Ancien' => 'neutre'][$s] ?? '');
}

function barre(string $libelle, int $n, int $max): string
{
    return '<div class="barre-ligne"><span>' . h($libelle) . '</span><svg viewBox="0 0 100 10" preserveAspectRatio="none" aria-hidden="true"><rect class="fond" width="100" height="10"/><rect class="val" width="'
        . round($max > 0 ? 100 * $n / $max : 0, 1) . '" height="10"/></svg><b>' . $n . '</b></div>';
}

function options_membres(array $membres): array
{
    $r = [];
    foreach ($membres as $m) {
        $r[$m['id']] = designation($m, true);
    }
    return $r;
}

/** Page d'erreur complète. */
function page_erreur(int $code, string $titre, string $texte): void
{
    http_response_code($code);
    debut($titre, 'Erreur ' . $code, $texte);
    echo '<p>', bouton(url('accueil'), utilisateur() ? 'Retour à l’accueil' : 'Se connecter', 'primary'), '</p>';
    fin();
}
