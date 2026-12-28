<?php
// Lecture des membres, postes et unités, et opérations communes.
if (!defined('SITE41')) { http_response_code(404); exit; }

const FONCTIONS = [
    'cmd_legion' => 'Commandant de la légion',
    'second' => 'Commandant en second',
    'oe_legion' => 'Officier exécutif de la légion',
    'co' => 'Officier de commandement de compagnie',
    'oe_cie' => 'Officier exécutif de compagnie',
    'chef' => 'Chef de section',
    'adjoint' => 'Adjoint au chef de section',
    'groupe' => 'Responsable de groupe',
    'soldat' => 'Soldat',
    'jedi' => 'Jedi',
    'autre' => 'Autre (aucun droit particulier)',
];
const CATEGORIES = [
    'sup' => 'Officiers supérieurs',
    'officier' => 'Officiers',
    'sousoff' => 'Sous-officiers',
    'hdr' => 'Hommes du rang',
    'jedi' => 'Jedi',
];
const TYPES_UNITE = ['em' => 'État-major', 'compagnie' => 'Compagnie', 'section' => 'Section', 'detachement' => 'Détachement'];
const CLASSES = [
    '1' => 'Médailles de haut rang (1re classe)',
    '2' => 'Distinctions et citations (2e classe)',
    '3' => 'Distinctions tactiques (3e classe)',
    'ruban' => 'Rubans de spécialité (cumulables)',
    'jedi' => 'Récompenses de prestige (Jedi régimentaires)',
];
const RUBAN_MAX = 4;
const AUTORISATIONS = ['kama' => 'Kama', 'recruteur' => 'Recruteur 41st', 'formateur_cct' => 'Formateur CCT', 'formation_cmd' => 'Formation CMD de mission'];
const FORMATIONS_JEDI = ['grappin' => 'Formation grappin', 'jumelles' => 'Formation jumelles', 'permis_atrt' => 'Permis ATRT', 'permis_barc' => 'Permis BARC'];
const QUOTAS_JEDI = ['cours' => 'Cours ou gérance d’entraînement', 'participation' => 'Participation à un entraînement'];

const SQL_MEMBRES = 'SELECT m.*, g.code AS grade, g.nom AS grade_nom, g.categorie, g.ordre AS grade_ordre,
        s.nom AS specialite, s.reserve AS spe_reserve,
        k.nom AS marqueur, k.absence AS k_absence, k.bloque_promo,
        EXISTS(SELECT 1 FROM {reserves} r WHERE r.membre_id = m.id AND r.en_cours = 1) AS en_reserve
    FROM {membres} m
    LEFT JOIN {grades} g ON g.id = m.grade_id
    LEFT JOIN {specialites} s ON s.id = m.specialite_id
    LEFT JOIN {marqueurs} k ON k.id = m.marqueur_id';

function membre(int $id): ?array
{
    return ligne(SQL_MEMBRES . ' WHERE m.id = ?', [$id]);
}

function membre_ou_erreur(int $id): array
{
    $m = membre($id);
    if (!$m) {
        throw new Introuvable('Ce membre n’existe pas ou plus.');
    }
    return $m;
}

/** Membres présents, du plus haut au plus bas grade. */
function membres_actuels(): array
{
    static $l = null;
    return $l ?? $l = lignes(SQL_MEMBRES . ' WHERE m.ancien = 0 ORDER BY g.ordre IS NULL, g.ordre, m.date_promo DESC, m.nom');
}

/** Matricule à la façon de la légion : 55-50. */
function matricule(?string $m): string
{
    return $m !== null && preg_match('/^\d{4}$/', $m) ? substr($m, 0, 2) . '-' . substr($m, 2) : (string) $m;
}

function designation(array $m, bool $avec_grade = false): string
{
    return trim(($avec_grade && !empty($m['grade']) ? $m['grade'] . ' ' : '') . trim(matricule($m['matricule'] ?? '') . ' ' . $m['nom']));
}

function statut(array $m): string
{
    if ($m['ancien']) {
        return 'Ancien';
    }
    if ($m['en_reserve'] || $m['spe_reserve']) {
        return 'Réserve';
    }
    return $m['k_absence'] || $m['jedi_absence'] ? 'En absence' : 'Actif';
}

const SQL_POSTES = 'SELECT p.*, g.code AS grade, g.ordre AS grade_ordre, u.nom AS unite, u.type AS unite_type,
        u.parent_id, u.specialite_id AS unite_specialite, pu.nom AS compagnie,
        m.matricule, m.nom, m.ancien, mg.code AS membre_grade,
        x.titre AS perso_titre, x.matricule AS perso_matricule, x.nom AS perso_nom
    FROM {postes} p
    JOIN {unites} u ON u.id = p.unite_id
    LEFT JOIN {unites} pu ON pu.id = u.parent_id
    LEFT JOIN {grades} g ON g.id = p.grade_id
    LEFT JOIN {membres} m ON m.id = p.membre_id
    LEFT JOIN {personnages} x ON x.id = p.personnage_id
    LEFT JOIN {grades} mg ON mg.id = m.grade_id';

/** Personnages RP, avec les membres qui les jouent et les postes tenus. */
function personnages(): array
{
    static $l = null;
    if ($l === null) {
        $l = [];
        foreach (lignes('SELECT x.*, g.code AS grade FROM {personnages} x LEFT JOIN {grades} g ON g.id = x.grade_id ORDER BY x.ordre, x.nom') as $x) {
            $l[(int) $x['id']] = $x + ['joueurs' => [], 'postes' => []];
        }
        foreach (lignes('SELECT j.personnage_id, m.id, m.matricule, m.nom, g.code AS grade FROM {personnage_joueurs} j JOIN {membres} m ON m.id = j.membre_id AND m.ancien = 0 LEFT JOIN {grades} g ON g.id = m.grade_id ORDER BY g.ordre, m.nom') as $j) {
            $l[(int) $j['personnage_id']]['joueurs'][] = $j;
        }
        foreach (lignes(SQL_POSTES . ' WHERE p.personnage_id IS NOT NULL ORDER BY u.ordre, p.ordre') as $p) {
            $l[(int) $p['personnage_id']]['postes'][] = $p;
        }
    }
    return $l;
}

/** « 10-04 Gree », « Générale Luminara Unduli ». */
function designation_perso(array $x): string
{
    return trim(trim(($x['titre'] ?? '') . ' ' . matricule($x['matricule'] ?? '')) . ' ' . $x['nom']);
}

function postes_de(int $membre_id): array
{
    static $tout = null;
    if ($membre_id === 0) {
        $tout = null;
        return [];
    }
    if ($tout === null) {
        $tout = [];
        foreach (lignes(SQL_POSTES . ' WHERE p.membre_id IS NOT NULL ORDER BY u.ordre, p.ordre, p.id') as $p) {
            $tout[(int) $p['membre_id']][] = $p;
        }
    }
    return $tout[$membre_id] ?? [];
}

function libelle_postes(array $postes): string
{
    return implode(', ', array_map(static fn($p) => $p['titre'] . ' · ' . $p['unite'] . ($p['tempo'] ? ' (tempo)' : ''), $postes));
}

function unites(): array
{
    static $u = null;
    if ($u === null) {
        $u = [];
        foreach (lignes('SELECT u.*, s.nom AS specialite FROM {unites} u LEFT JOIN {specialites} s ON s.id = u.specialite_id ORDER BY u.ordre, u.id') as $l) {
            $u[(int) $l['id']] = $l;
        }
    }
    return $u;
}

function grades(): array
{
    static $g = null;
    if ($g === null) {
        $g = [];
        foreach (lignes('SELECT * FROM {grades} ORDER BY ordre, id') as $l) {
            $g[(int) $l['id']] = $l;
        }
    }
    return $g;
}

function specialites(): array
{
    static $s = null;
    if ($s === null) {
        $s = [];
        foreach (lignes('SELECT * FROM {specialites} ORDER BY ordre, id') as $l) {
            $s[(int) $l['id']] = $l;
        }
    }
    return $s;
}

function medailles(): array
{
    static $m = null;
    if ($m === null) {
        $m = [];
        foreach (lignes('SELECT * FROM {medailles} ORDER BY ordre, id') as $l) {
            $m[(int) $l['id']] = $l;
        }
    }
    return $m;
}

function decorations_de(int $membre_id): array
{
    $r = [];
    foreach (lignes('SELECT d.*, m.nom, m.classe, m.icone FROM {decorations} d JOIN {medailles} m ON m.id = d.medaille_id WHERE d.membre_id = ? ORDER BY m.ordre, m.id', [$membre_id]) as $d) {
        $r[(int) $d['medaille_id']] = $d;
    }
    return $r;
}

function bloc(string $cle): ?array
{
    return ligne('SELECT * FROM {blocs} WHERE cle = ?', [$cle]);
}

/* ---------- Écritures ---------- */

function faire_promotion(array $m, array $grade, string $motif, string $type = 'promotion'): int
{
    return transaction(static function () use ($m, $grade, $motif, $type) {
        modifier('membres', (int) $m['id'], ['grade_id' => $grade['id'], 'date_promo' => date('Y-m-d'), 'maj_le' => maintenant()]);
        $id = inserer('promotions', [
            'membre_id' => $m['id'], 'ancien_grade' => (string) $m['grade'], 'nouveau_grade' => $grade['code'],
            'le' => date('Y-m-d'), 'par_nom' => nom_utilisateur(), 'motif' => $motif, 'type' => $type,
        ]);
        journal($type === 'promotion' ? 'Promotion' : 'Changement de grade', designation($m), ($m['grade'] ?: 'sans grade') . ' → ' . $grade['code'] . ($motif !== '' ? ' : ' . $motif : ''));
        garantir_admin();
        return $id;
    });
}

function faire_decoration(array $m, array $medaille, string $motif): int
{
    return transaction(static function () use ($m, $medaille, $motif) {
        $d = ligne('SELECT * FROM {decorations} WHERE membre_id = ? AND medaille_id = ?', [$m['id'], $medaille['id']]);
        $donnees = ['le' => date('Y-m-d'), 'par_nom' => nom_utilisateur(), 'motif' => $motif];
        if ($d) {
            $niveau = (int) $d['niveau'] + 1;
            modifier('decorations', (int) $d['id'], $donnees + ['niveau' => $niveau]);
            $id = (int) $d['id'];
        } else {
            $niveau = 1;
            $id = inserer('decorations', $donnees + ['membre_id' => $m['id'], 'medaille_id' => $medaille['id'], 'niveau' => 1]);
        }
        journal('Médaille décernée', designation($m), $medaille['nom'] . ($medaille['classe'] === 'ruban' ? ' (ruban n° ' . $niveau . ')' : '') . ($motif !== '' ? ' : ' . $motif : ''));
        return $id;
    });
}

/** Relie un compte sans droits à une fiche du registre : le grade et le poste donnent alors les droits. */
function relier_compte(int $compte_id, int $membre_id): string
{
    $c = ligne('SELECT * FROM {comptes} WHERE id = ? AND membre_id IS NULL AND staff = 0', [$compte_id]);
    $m = membre($membre_id);
    if (!$c || !$m || $m['ancien']) {
        throw new ErreurMetier('Cette inscription a déjà été traitée, ou le membre a quitté la légion.');
    }
    if (valeur('SELECT id FROM {comptes} WHERE membre_id = ?', [$membre_id])) {
        throw new ErreurMetier(designation($m) . ' a déjà un compte.');
    }
    $identifiant = identifiant_membre($m);
    if (valeur('SELECT id FROM {comptes} WHERE identifiant = ? AND id <> ?', [$identifiant, $compte_id])) {
        throw new ErreurMetier('Un autre compte utilise déjà l’identifiant ' . $identifiant . '. Traite-le d’abord.');
    }
    modifier('comptes', $compte_id, ['membre_id' => $membre_id, 'identifiant' => $identifiant]);
    journal('Compte relié', designation($m, true), 'Inscription : ' . $c['identifiant'] . ($c['nom'] !== '' ? ' ' . $c['nom'] : ''));
    return $identifiant;
}

/** Refuse toute opération qui laisserait le site sans administrateur. */
function garantir_admin(): void
{
    $n = (int) valeur("SELECT COUNT(*) FROM {comptes} c LEFT JOIN {membres} m ON m.id = c.membre_id LEFT JOIN {grades} g ON g.id = m.grade_id
        WHERE c.actif = 1 AND (c.staff = 1 OR (m.ancien = 0 AND (g.categorie = 'sup'
            OR EXISTS (SELECT 1 FROM {membre_sets} ms JOIN {sets} s ON s.id = ms.set_id WHERE ms.membre_id = m.id AND s.droits = 'admin'))))");
    if ($n === 0) {
        throw new ErreurMetier('Opération refusée : elle laisserait le site sans aucun administrateur.');
    }
}

/* ---------- Annonces à coller sur Discord ---------- */

/** Neutralise les mentions et la mise en forme Discord dans un texte saisi. */
function texte_discord(string $s): string
{
    $s = preg_replace('/([\\\\*_~`|>])/u', '\\\\$1', $s);
    return str_replace('@', "@\u{200B}", $s);
}

function annonce_promotion(array $p, array $m): string
{
    $t = "**41st LÉGION D'ÉLITE · PROMOTION**\n\n**" . texte_discord(designation($m)) . '** est promu au grade de **' . texte_discord($p['nouveau_grade']) . '**'
        . ($p['ancien_grade'] !== '' ? ' (auparavant ' . texte_discord($p['ancien_grade']) . ')' : '') . '.';
    if (trim((string) $p['motif']) !== '') {
        $t .= "\n\n" . texte_discord($p['motif']);
    }
    return $t . "\n\n" . ($p['par_nom'] !== '' ? 'Décision : ' . texte_discord($p['par_nom']) . ', ' : '') . 'le ' . date_fr($p['le']) . "\n*Voir et savoir pour la gloire !*";
}

function annonce_medaille(array $d, array $m): string
{
    $t = "**41st LÉGION D'ÉLITE · DISTINCTION**\n\n**" . texte_discord(designation($m, true)) . '** reçoit : **' . texte_discord($d['nom'])
        . ($d['classe'] === 'ruban' ? ' (' . $d['niveau'] . ($d['niveau'] > 1 ? 'e' : 'er') . ' ruban)' : '') . '**.';
    if (trim((string) $d['motif']) !== '') {
        $t .= "\n\n" . texte_discord($d['motif']);
    }
    return $t . "\n\n" . ($d['par_nom'] !== '' ? 'Décision : ' . texte_discord($d['par_nom']) . ', ' : '') . 'le ' . date_fr($d['le']) . "\n*Voir et savoir pour la gloire !*";
}
