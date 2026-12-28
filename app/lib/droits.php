<?php
/* Règles d'accès. Toutes les vérifications du site passent par ce fichier.

   Le GRADE du membre (registre de l'effectif) donne le niveau :
     sup       officier supérieur : administrateur
     officier  ajoute, modifie et supprime les documents de son périmètre, promeut et propose
     sousoff   selon son poste : ajoute des documents, propose ; chef et adjoint promeuvent (art. 12 et 13)
     hdr       lecture seule
     aucun     compte inscrit mais pas encore relié à une fiche : n'ouvre aucune page
     jedi      promeut dans toute la légion, dans la limite du poste occupé (art. 17)
   Le POSTE (organigramme) donne le périmètre : la section, la compagnie ou la légion.
   « Staff » est attribué sur le compte et vaut administrateur.
   Les SETS DE PERMISSIONS s'ajoutent à ces droits de base, membre par membre. Ils ne retirent jamais rien. */
if (!defined('SITE41')) { http_response_code(404); exit; }

const ROLES = [
    'admin' => 'Administrateur', 'officier' => 'Officier', 'sousoff' => 'Sous-officier',
    'hdr' => 'Homme du rang', 'jedi' => 'Jedi', 'aucun' => 'Sans droits',
];

/** Permissions que l'on peut mettre dans un set. « admin » est réservé au set Administrateur. */
const DROITS = [
    'commandement' => ['Données de commandement', 'Tableau de bord, blâmes, notes, anciens membres et documents réservés aux officiers.'],
    'effectif' => ['Gérer l’effectif', 'Ajouter et modifier les fiches, blâmes et notes compris, les personnages RP et la réserve.'],
    'organigramme' => ['Gérer l’organigramme', 'Unités, postes et titulaires.'],
    'documents' => ['Gérer tous les documents', 'Ajouter, modifier et supprimer dans toutes les rubriques.'],
    'proposer' => ['Proposer', 'Proposer des promotions et des médailles.'],
    'promotions' => ['Promouvoir', 'Promouvoir dans toute la légion, sauf aux grades d’officier supérieur et chez les Jedi.'],
    'medailles' => ['Décerner les médailles', 'Toutes les classes, dans toute la légion.'],
    'blacklist' => ['Voir la blacklist', 'Lecture seule.'],
    'blacklist_gerer' => ['Gérer la blacklist', 'Voir, ajouter, modifier et retirer.'],
    'contenu' => ['Modifier les textes', 'Accueil, page Organisation, fiches de poste et codes radio.'],
];

/** Sets de chaque membre : identifiant du membre => liste de sets. */
function sets_des_membres(bool $recharger = false): array
{
    static $r = null;
    if ($r === null || $recharger) {
        $r = [];
        foreach (lignes('SELECT ms.membre_id, s.* FROM {membre_sets} ms JOIN {sets} s ON s.id = ms.set_id ORDER BY s.systeme DESC, s.nom') as $l) {
            $r[(int) $l['membre_id']][(int) $l['id']] = $l;
        }
    }
    return $r;
}

function droits_des_sets(array $sets): array
{
    $d = [];
    foreach ($sets as $s) {
        $d = array_merge($d, explode(',', $s['droits']));
    }
    return array_values(array_unique($d));
}

function role_de(array $u): string
{
    if ($u['compte']['staff'] || (!empty($u['membre']) && in_array('admin', $u['droits'] ?? [], true))) {
        return 'admin';
    }
    $cat = $u['membre']['categorie'] ?? null;
    return $cat === 'sup' ? 'admin' : ($cat ?? 'aucun');
}

/** Compte créé depuis la page de connexion, qu'un administrateur n'a pas encore relié à une fiche. */
function sans_droits(): bool
{
    return (utilisateur()['role'] ?? 'aucun') === 'aucun';
}

function inscriptions_en_attente(): int
{
    return (int) valeur('SELECT COUNT(*) FROM {comptes} WHERE membre_id IS NULL AND staff = 0');
}

function est_admin(): bool
{
    return (utilisateur()['role'] ?? '') === 'admin';
}

/** Permission reçue par un set. Un administrateur les a toutes. */
function a_droit(string $droit): bool
{
    return est_admin() || (!sans_droits() && in_array($droit, utilisateur()['droits'] ?? [], true));
}

/** Administrateur par son grade ou le rôle Staff, sans passer par un set. */
function admin_de_base(array $m, ?array $compte = null): bool
{
    return $m['categorie'] === 'sup' || !empty($compte['staff']);
}

/** Officier par son grade, ou administrateur. */
function a_rang_officier(): bool
{
    return in_array(utilisateur()['role'] ?? '', ['admin', 'officier'], true);
}

/** Accès aux données de commandement : officier, administrateur ou permission. */
function est_officier(): bool
{
    return a_rang_officier() || a_droit('commandement');
}

function est_grade(): bool
{
    return in_array(utilisateur()['role'] ?? '', ['admin', 'officier', 'sousoff', 'jedi'], true)
        || a_droit('proposer') || a_droit('promotions') || a_droit('medailles');
}

/** Blacklist : à partir de sous-officier, ou par permission. */
function peut_voir_blacklist(): bool
{
    return in_array(utilisateur()['role'] ?? '', ['admin', 'officier', 'sousoff'], true) || a_droit('blacklist') || a_droit('blacklist_gerer');
}

function exiger(bool $condition): void
{
    if (!$condition) {
        throw new AccesRefuse('Ni ton grade, ni ton poste, ni tes permissions ne donnent accès à cette page ou à cette action.');
    }
}

function a_fonction(array $fonctions): bool
{
    foreach (utilisateur()['postes'] ?? [] as $p) {
        if (in_array($p['fonction'], $fonctions, true)) {
            return true;
        }
    }
    return false;
}

function commande_legion(): bool
{
    return a_fonction(['cmd_legion', 'second', 'oe_legion']);
}

/** Unités placées sous l'une des fonctions données. */
function mes_unites(array $fonctions): array
{
    $r = [];
    foreach (utilisateur()['postes'] ?? [] as $p) {
        if (!in_array($p['fonction'], $fonctions, true)) {
            continue;
        }
        if (in_array($p['fonction'], ['cmd_legion', 'second', 'oe_legion'], true)) {
            return array_keys(unites());
        }
        $r[] = (int) $p['unite_id'];
        if (in_array($p['fonction'], ['co', 'oe_cie'], true)) {
            foreach (unites() as $u) {
                if ((int) $u['parent_id'] === (int) $p['unite_id']) {
                    $r[] = (int) $u['id'];
                }
            }
        }
    }
    return array_values(array_unique($r));
}

function specialites_des_unites(array $ids): array
{
    $r = [];
    foreach (unites() as $u) {
        if ($u['specialite_id'] && in_array((int) $u['id'], $ids, true)) {
            $r[] = (int) $u['specialite_id'];
        }
    }
    return array_values(array_unique($r));
}

/** Le membre visé est-il dans ces unités ? À défaut de poste, sa spécialité fait foi. */
function dans_unites(array $m, array $unites): bool
{
    if (!$unites) {
        return false;
    }
    $postes = postes_de((int) $m['id']);
    foreach ($postes as $p) {
        if (in_array((int) $p['unite_id'], $unites, true)) {
            return true;
        }
    }
    return !$postes && $m['specialite_id'] && in_array((int) $m['specialite_id'], specialites_des_unites($unites), true);
}

/* ---------- Documents ---------- */

/** Rubriques où l'utilisateur peut ajouter un document. 0 = documents généraux. */
function rubriques_documents(): array
{
    $u = utilisateur();
    $avec_docs = array_keys(array_filter(specialites(), static fn($s) => $s['documents']));
    if (a_droit('documents')) {
        return array_merge([0], $avec_docs);
    }
    if (!$u || !in_array($u['role'], ['officier', 'sousoff'], true)) {
        return [];
    }
    $fonctions = ['cmd_legion', 'second', 'oe_legion', 'co', 'oe_cie', 'chef', 'adjoint', 'groupe'];
    $r = specialites_des_unites(mes_unites($fonctions));
    if ($u['role'] === 'officier') {
        if (commande_legion()) {
            $r[] = 0;
        }
        if ($u['membre']['specialite_id']) {
            $r[] = (int) $u['membre']['specialite_id'];
        }
    }
    return array_values(array_unique(array_intersect($r, array_merge([0], $avec_docs))));
}

function peut_voir_document(array $d): bool
{
    if ($d['supprime_le'] !== null) {
        return est_admin();
    }
    return !$d['reserve_officiers'] || est_officier();
}

function peut_modifier_document(array $d): bool
{
    $u = utilisateur();
    if (!$u || $d['supprime_le'] !== null || !peut_voir_document($d) || !in_array((int) $d['specialite_id'], rubriques_documents(), true)) {
        return false;
    }
    if (a_rang_officier() || a_droit('documents')) {
        return true;
    }
    // Sous-officier : ses propres documents ; le chef de section tient à jour ceux de sa spécialité (art. 12).
    return (int) $d['auteur_id'] === (int) $u['compte']['id']
        || in_array((int) $d['specialite_id'], specialites_des_unites(mes_unites(['chef'])), true);
}

function peut_supprimer_document(array $d): bool
{
    return (a_rang_officier() || a_droit('documents')) && peut_voir_document($d) && $d['supprime_le'] === null && in_array((int) $d['specialite_id'], rubriques_documents(), true);
}

/** Droit de regard des ARC (art. 16) : consultatif, à partir de sous-officier. */
function peut_observer(): bool
{
    if (est_admin()) {
        return true;
    }
    $u = utilisateur();
    if (!$u || !in_array($u['role'], ['officier', 'sousoff'], true)) {
        return false;
    }
    foreach ($u['postes'] as $p) {
        if ($p['unite_type'] === 'detachement') {
            return true;
        }
    }
    return false;
}

/* ---------- Promotions ---------- */

function peut_proposer(): bool
{
    return est_grade();
}

function est_moi(array $m): bool
{
    $u = utilisateur();
    return $u && $u['membre'] && (int) $u['membre']['id'] === (int) $m['id'];
}

/** Grades au-dessus de celui du membre, dans la même filière. */
function grades_superieurs(array $m): array
{
    if (!$m['grade_id']) {
        return est_admin() ? grades() : [];
    }
    return array_filter(grades(), static fn($g) => (int) $g['ordre'] < (int) $m['grade_ordre'] && ($g['categorie'] === 'jedi') === ($m['categorie'] === 'jedi'));
}

/** Null si l'utilisateur peut promouvoir lui-même, sinon la raison du refus. */
function refus_promotion(array $m, array $grade): ?string
{
    $u = utilisateur();
    if (!$u) {
        return 'Connexion requise.';
    }
    if ($m['ancien']) {
        return 'Ce membre a quitté la légion.';
    }
    if (!isset(grades_superieurs($m)[(int) $grade['id']])) {
        return 'Ce grade n’est pas au-dessus du grade actuel.';
    }
    if (est_admin()) {
        return null;
    }
    if (est_moi($m)) {
        return 'Personne ne se promeut soi-même.';
    }
    if ($m['bloque_promo']) {
        return 'Ce membre porte le marqueur « ' . $m['marqueur'] . ' ».';
    }
    if ($m['categorie'] === 'jedi') {
        return 'La promotion d’un Jedi relève du commandement.';
    }
    if (a_droit('promotions')) {
        return $grade['categorie'] === 'sup' ? 'Seul un administrateur nomme un officier supérieur.' : null;
    }
    if ($u['role'] === 'jedi') {
        // Art. 17 : jamais au-dessus du grade du poste réellement occupé.
        $plafonds = array_filter(array_map(static fn($p) => $p['grade_ordre'] === null ? null : (int) $p['grade_ordre'], postes_de((int) $m['id'])), static fn($o) => $o !== null);
        if ($plafonds ? (int) $grade['ordre'] >= min($plafonds) : $grade['promo_section']) {
            return null;
        }
        return 'Le grade dépasse celui du poste occupé (art. 17).';
    }
    if ($u['role'] === 'officier') {
        if ((int) $grade['ordre'] <= (int) $u['membre']['grade_ordre']) {
            return 'Un officier promeut seulement en dessous de son propre grade.';
        }
        if (dans_unites($m, mes_unites(['cmd_legion', 'second', 'oe_legion', 'co', 'oe_cie', 'chef', 'adjoint']))) {
            return null;
        }
        return 'Ce membre n’est pas dans ta compagnie ou ta section.';
    }
    if ($u['role'] === 'sousoff') {
        if (!dans_unites($m, mes_unites(['chef', 'adjoint']))) {
            return 'Seuls le chef de section et son adjoint promeuvent, et dans leur section.';
        }
        return $grade['promo_section'] ? null : 'Au-dessus de CPL-C, il faut passer par une proposition (art. 12 et 13).';
    }
    return 'Ton grade ne permet pas de promouvoir.';
}

/** L'officier exécutif de la légion doit avoir l'accord du responsable de compagnie (art. 7). */
function accord_compagnie_requis(): bool
{
    return !a_droit('promotions') && a_fonction(['oe_legion']) && !a_fonction(['cmd_legion', 'second']);
}

/* ---------- Médailles ---------- */

function refus_medaille(array $m, array $med, array $deja): ?string
{
    $u = utilisateur();
    if (!$u) {
        return 'Connexion requise.';
    }
    if ($m['ancien']) {
        return 'Ce membre a quitté la légion.';
    }
    $niveau = (int) ($deja[(int) $med['id']]['niveau'] ?? 0) + 1;
    $ruban = $med['classe'] === 'ruban';
    if ($niveau > ($ruban ? RUBAN_MAX : 1)) {
        return 'Déjà décernée.';
    }
    if (est_admin()) {
        return null;
    }
    if (est_moi($m)) {
        return 'Personne ne se décore soi-même.';
    }
    if (a_droit('medailles')) {
        return null;
    }
    if (!in_array($u['role'], ['officier', 'sousoff'], true)) {
        return 'Ton grade ne permet pas de décerner une médaille.';
    }
    if (a_fonction(['cmd_legion', 'second'])) {
        return null;
    }
    if ($ruban && $niveau >= 3) {
        return 'Les 3e et 4e rubans sont réservés au commandement (art. 7 à 12).';
    }
    if ($med['classe'] === 'jedi') {
        return 'Cette récompense relève du commandement.';
    }
    if (a_fonction(['oe_legion'])) {
        return null;
    }
    if (dans_unites($m, mes_unites(['co', 'oe_cie']))) {
        return $med['classe'] === '1' ? 'La 1re classe relève de l’état-major.' : null;
    }
    if (dans_unites($m, mes_unites(['chef']))) {
        return $ruban || $med['classe'] === '3' ? null : 'Un chef de section décerne la 3e classe (art. 12).';
    }
    return 'Ton poste ne permet pas de décerner cette médaille à ce membre.';
}

/* ---------- Organigramme ---------- */

/** Un officier de compagnie affecte dans ses sections, sauf au poste de chef de section (art. 9 et 10). */
function peut_affecter(array $poste): bool
{
    if (a_droit('organigramme')) {
        return true;
    }
    return (utilisateur()['role'] ?? '') === 'officier'
        && $poste['unite_type'] === 'section' && $poste['fonction'] !== 'chef' && empty($poste['personnage_id'])
        && in_array((int) $poste['unite_id'], mes_unites(['co', 'oe_cie']), true);
}

function affectables(array $poste): array
{
    if (a_droit('organigramme')) {
        return membres_actuels();
    }
    $unites = mes_unites(['co', 'oe_cie']);
    return array_filter(membres_actuels(), static fn($m) => in_array($m['categorie'], ['hdr', 'sousoff'], true)
        && (!postes_de((int) $m['id']) || dans_unites($m, $unites)));
}

/* ---------- Effectif ---------- */

/** Ce membre est-il administrateur du site, par son grade, son compte ou un set ? */
function est_administrateur(array $m): bool
{
    return $m['categorie'] === 'sup' || in_array('admin', droits_des_sets(sets_des_membres()[(int) $m['id']] ?? []), true)
        || (bool) valeur('SELECT staff FROM {comptes} WHERE membre_id = ?', [$m['id']]);
}

/** La permission « Gérer l'effectif » ne touche ni à sa propre fiche, ni à celle d'un administrateur. */
function peut_modifier_fiche(array $m): bool
{
    return est_admin() || (a_droit('effectif') && !est_moi($m) && !est_administrateur($m));
}

/** Grades que l'utilisateur peut choisir sur une fiche. Le changer demande la permission de promouvoir. */
function grades_de_fiche(array $m): array
{
    if (est_admin()) {
        return grades();
    }
    if (a_droit('promotions')) {
        return array_filter(grades(), static fn($g) => (int) $g['id'] === (int) $m['grade_id'] || !in_array($g['categorie'], ['sup', 'jedi'], true));
    }
    return array_filter(grades(), static fn($g) => $m['id'] ? (int) $g['id'] === (int) $m['grade_id'] : $g['categorie'] === 'hdr');
}
