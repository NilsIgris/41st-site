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
   « Staff » est attribué sur le compte et vaut administrateur. */
if (!defined('SITE41')) { http_response_code(404); exit; }

const ROLES = [
    'admin' => 'Administrateur', 'officier' => 'Officier', 'sousoff' => 'Sous-officier',
    'hdr' => 'Homme du rang', 'jedi' => 'Jedi', 'aucun' => 'Sans droits',
];

function role_de(array $u): string
{
    if ($u['compte']['staff']) {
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

/** Officier ou administrateur : accès aux données de commandement. */
function est_officier(): bool
{
    return in_array(utilisateur()['role'] ?? '', ['admin', 'officier'], true);
}

function est_grade(): bool
{
    return in_array(utilisateur()['role'] ?? '', ['admin', 'officier', 'sousoff', 'jedi'], true);
}

/** Blacklist : à partir de sous-officier. */
function peut_voir_blacklist(): bool
{
    return in_array(utilisateur()['role'] ?? '', ['admin', 'officier', 'sousoff'], true);
}

function exiger(bool $condition): void
{
    if (!$condition) {
        throw new AccesRefuse('Ton grade ou ton poste ne donne pas accès à cette page ou à cette action.');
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
    if (est_admin()) {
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
    if (est_officier()) {
        return true;
    }
    // Sous-officier : ses propres documents ; le chef de section tient à jour ceux de sa spécialité (art. 12).
    return (int) $d['auteur_id'] === (int) $u['compte']['id']
        || in_array((int) $d['specialite_id'], specialites_des_unites(mes_unites(['chef'])), true);
}

function peut_supprimer_document(array $d): bool
{
    return est_officier() && $d['supprime_le'] === null && in_array((int) $d['specialite_id'], rubriques_documents(), true);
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
    return !est_admin() && a_fonction(['oe_legion']) && !a_fonction(['cmd_legion', 'second']);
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
    if (est_admin()) {
        return true;
    }
    return (utilisateur()['role'] ?? '') === 'officier'
        && $poste['unite_type'] === 'section' && $poste['fonction'] !== 'chef' && empty($poste['personnage_id'])
        && in_array((int) $poste['unite_id'], mes_unites(['co', 'oe_cie']), true);
}

function affectables(array $poste): array
{
    if (est_admin()) {
        return membres_actuels();
    }
    $unites = mes_unites(['co', 'oe_cie']);
    return array_filter(membres_actuels(), static fn($m) => in_array($m['categorie'], ['hdr', 'sousoff'], true)
        && (!postes_de((int) $m['id']) || dans_unites($m, $unites)));
}
